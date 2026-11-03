/**
 * BIP! Finder - Search Strategy Exporter
 *
 * Parses BIP! Finder Boolean queries into an Abstract Syntax Tree (AST),
 * serializes them into PRISMA-S compliant methods records, Haddaway et al. (2022) JSON,
 * and translations for PubMed, OpenAlex (OQL), Scopus, and Web of Science.
 *
 * Licensed under GNU GPL compatible terms.
 */

(function (root, factory) {
    if (typeof module === 'object' && module.exports) {
        // Node / CommonJS
        module.exports = factory();
    } else {
        // Browser globals
        root['SearchStrategyExporter'] = factory();
    }
}(typeof self !== 'undefined' ? self : this, () => {
    'use strict';

    // =========================================================================
    // 1. AST Node Definitions
    // =========================================================================

    class TermNode {
        constructor(value, field = null) {
            this.type = 'Term';
            this.value = value;
            this.field = field; // e.g. 'title', 'abstract', 'authors'
        }
    }

    class PhraseNode {
        constructor(value, slop = null, field = null) {
            this.type = 'Phrase';
            this.value = value;
            this.slop = slop; // e.g. ~3
            this.field = field;
        }
    }

    class NotNode {
        constructor(operand) {
            this.type = 'Not';
            this.operand = operand;
        }
    }

    class AndNode {
        constructor(children, isImplicit = false) {
            this.type = 'And';
            this.children = children;
            this.isImplicit = isImplicit;
        }
    }

    class OrNode {
        constructor(children) {
            this.type = 'Or';
            this.children = children;
        }
    }

    class GroupNode {
        constructor(child) {
            this.type = 'Group';
            this.child = child;
        }
    }

    // =========================================================================
    // 2. Lexer / Tokenizer
    // =========================================================================

    const TokenType = {
        LPAREN: 'LPAREN',
        RPAREN: 'RPAREN',
        AND: 'AND',
        OR: 'OR',
        NOT: 'NOT',
        PHRASE: 'PHRASE',
        TERM: 'TERM',
        EOF: 'EOF',
    };

    class Tokenizer {
        constructor(input) {
            this.input = (input || '').trim();
            this.pos = 0;
            this.length = this.input.length;
        }

        peek() {
            return this.pos < this.length ? this.input[this.pos] : null;
        }

        getChar() {
            return this.pos < this.length ? this.input[this.pos++] : null;
        }

        skipWhitespace() {
            let skipped = false;
            while (this.pos < this.length && /\s/.test(this.input[this.pos])) {
                this.pos++;
                skipped = true;
            }
            return skipped;
        }

        nextToken() {
            const hadLeadingSpace = this.skipWhitespace();

            if (this.pos >= this.length) {
                return { type: TokenType.EOF, value: '', hadLeadingSpace };
            }

            const ch = this.peek();

            if (ch === '(') {
                this.getChar();
                return { type: TokenType.LPAREN, value: '(', hadLeadingSpace };
            }

            if (ch === ')') {
                this.getChar();
                return { type: TokenType.RPAREN, value: ')', hadLeadingSpace };
            }

            // Quoted phrase: "..." with optional proximity slop ~N
            if (ch === '"') {
                this.getChar(); // consume opening quote
                let phrase = '';
                while (this.pos < this.length) {
                    const c = this.getChar();
                    if (c === '"') {
                        break;
                    }
                    if (c === '\\' && this.pos < this.length) {
                        phrase += this.getChar();
                    } else {
                        phrase += c;
                    }
                }

                // Check for phrase slop: e.g. ~3
                let slop = null;
                if (this.peek() === '~') {
                    const savePos = this.pos;
                    this.getChar(); // consume ~
                    let slopStr = '';
                    while (this.pos < this.length && /\d/.test(this.input[this.pos])) {
                        slopStr += this.getChar();
                    }
                    if (slopStr.length > 0) {
                        slop = parseInt(slopStr, 10);
                    } else {
                        this.pos = savePos;
                    }
                }

                return {
                    type: TokenType.PHRASE,
                    value: phrase,
                    slop,
                    hadLeadingSpace,
                };
            }

            // Negation prefixes '-' or '!'
            if ((ch === '-' || ch === '!') && this.pos + 1 < this.length && !/\s/.test(this.input[this.pos + 1])) {
                this.getChar();
                return { type: TokenType.NOT, value: 'NOT', hadLeadingSpace };
            }

            // Operator symbols '&&' or '||'
            if (ch === '&' && this.pos + 1 < this.length && this.input[this.pos + 1] === '&') {
                this.pos += 2;
                return { type: TokenType.AND, value: 'AND', hadLeadingSpace };
            }
            if (ch === '|' && this.pos + 1 < this.length && this.input[this.pos + 1] === '|') {
                this.pos += 2;
                return { type: TokenType.OR, value: 'OR', hadLeadingSpace };
            }

            // Word / Term / Operator
            let word = '';
            while (this.pos < this.length) {
                const c = this.peek();
                if (/\s/.test(c) || c === '(' || c === ')' || c === '"') {
                    break;
                }
                word += this.getChar();
            }

            // Check if uppercase operator
            if (word === 'AND') {
                return { type: TokenType.AND, value: 'AND', hadLeadingSpace };
            }
            if (word === 'OR') {
                return { type: TokenType.OR, value: 'OR', hadLeadingSpace };
            }
            if (word === 'NOT') {
                return { type: TokenType.NOT, value: 'NOT', hadLeadingSpace };
            }

            // Handle field prefix if term has format e.g. "title:word"
            let field = null;
            const colonIndex = word.indexOf(':');
            if (colonIndex > 0 && colonIndex < word.length - 1) {
                const possibleField = word.substring(0, colonIndex).toLowerCase();
                if (['title', 'abstract', 'authors', 'doi', 'year', 'journal'].includes(possibleField)) {
                    field = possibleField;
                    word = word.substring(colonIndex + 1);
                }
            }

            return {
                type: TokenType.TERM,
                value: word,
                field,
                hadLeadingSpace,
            };
        }
    }

    // =========================================================================
    // 3. Parser (Recursive Descent with Operator Precedence)
    // =========================================================================

    class Parser {
        constructor(input) {
            this.tokenizer = new Tokenizer(input);
            this.currentToken = this.tokenizer.nextToken();
            this.hasUnparenthesizedMixedBool = false;
        }

        eat(expectedType) {
            if (this.currentToken.type === expectedType) {
                const token = this.currentToken;
                this.currentToken = this.tokenizer.nextToken();
                return token;
            }
            throw new Error(`Unexpected token ${this.currentToken.type}, expected ${expectedType}`);
        }

        parse() {
            if (this.currentToken.type === TokenType.EOF) {
                return null;
            }
            const ast = this.parseOr();
            return ast;
        }

        // OR expression (lowest precedence)
        parseOr() {
            const left = this.parseAnd();

            const orChildren = [left];
            let sawOr = false;

            while (this.currentToken.type === TokenType.OR) {
                sawOr = true;
                this.eat(TokenType.OR);
                const right = this.parseAnd();
                orChildren.push(right);
            }

            if (sawOr) {
                // Check if any child is an unparenthesized AND node
                for (const child of orChildren) {
                    if (child instanceof AndNode) {
                        this.hasUnparenthesizedMixedBool = true;
                    }
                }
                return new OrNode(orChildren);
            }

            return left;
        }

        // AND expression (middle precedence; handles both explicit AND and whitespace implicit AND)
        parseAnd() {
            const left = this.parseUnary();
            const andChildren = [left];
            let sawExplicitAnd = false;

            while (
                this.currentToken.type === TokenType.AND ||
                (this.currentToken.type !== TokenType.OR &&
                 this.currentToken.type !== TokenType.RPAREN &&
                 this.currentToken.type !== TokenType.EOF)
            ) {
                let isImplicit = false;
                if (this.currentToken.type === TokenType.AND) {
                    sawExplicitAnd = true;
                    this.eat(TokenType.AND);
                } else {
                    isImplicit = true;
                }

                const right = this.parseUnary();
                andChildren.push(right);

                if (isImplicit) {
                    // implicit AND between terms
                }
            }

            if (andChildren.length > 1) {
                return new AndNode(andChildren, !sawExplicitAnd);
            }

            return left;
        }

        // NOT unary (highest precedence)
        parseUnary() {
            if (this.currentToken.type === TokenType.NOT) {
                this.eat(TokenType.NOT);
                const operand = this.parsePrimary();
                return new NotNode(operand);
            }
            return this.parsePrimary();
        }

        // Primary: Term, Phrase, or Parenthesized expression
        parsePrimary() {
            const token = this.currentToken;

            if (token.type === TokenType.LPAREN) {
                this.eat(TokenType.LPAREN);
                const inner = this.parseOr();
                if (this.currentToken.type === TokenType.RPAREN) {
                    this.eat(TokenType.RPAREN);
                }
                return new GroupNode(inner);
            }

            if (token.type === TokenType.PHRASE) {
                this.eat(TokenType.PHRASE);
                return new PhraseNode(token.value, token.slop, token.field);
            }

            if (token.type === TokenType.TERM) {
                this.eat(TokenType.TERM);
                return new TermNode(token.value, token.field);
            }

            // Recovery for unexpected token: treat as term
            const fallbackValue = token.value || '';
            this.currentToken = this.tokenizer.nextToken();
            return new TermNode(fallbackValue);
        }
    }

    // =========================================================================
    // 4. Differences & Validation Inspector
    // =========================================================================

    class QueryInspector {
        static inspect(ast) {
            const terms = [];
            const phrases = [];
            const wildcards = [];
            let hasNot = false;

            function traverse(node) {
                if (!node) {
                    return;
                }
                if (node instanceof TermNode) {
                    terms.push(node.value);
                    if (node.value.includes('*') || node.value.includes('?')) {
                        wildcards.push(node.value);
                    }
                } else if (node instanceof PhraseNode) {
                    phrases.push(node.value);
                    if (node.value.includes('*') || node.value.includes('?')) {
                        wildcards.push(node.value);
                    }
                } else if (node instanceof NotNode) {
                    hasNot = true;
                    traverse(node.operand);
                } else if (node instanceof GroupNode) {
                    traverse(node.child);
                } else if (node instanceof AndNode || node instanceof OrNode) {
                    for (const child of node.children) {
                        traverse(child);
                    }
                }
            }

            traverse(ast);
            return { terms, phrases, wildcards, hasNot };
        }
    }

    // =========================================================================
    // 5. Target Serializers
    // =========================================================================

    /**
     * Serializer for PubMed
     */
    class PubMedSerializer {
        static serialize(ast, context = {}) {
            const differences = [];
            const warnings = [];

            // Default field note
            differences.push(
                'BIP! Finder searches title, abstract, and authors by default. In PubMed, [tiab] searches title and abstract only.'
            );

            function serializeNode(node, parentType = null) {
                if (!node) {
                    return '';
                }

                if (node instanceof TermNode) {
                    const val = node.value;

                    // Wildcard checks for PubMed
                    if (val.includes('*')) {
                        const parts = val.split('*');
                        const prefix = parts[0] || '';
                        if (prefix.length === 0) {
                            warnings.push(`PubMed does not support leading wildcards ('${val}').`);
                            differences.push(`Leading wildcard in '${val}' is not supported by PubMed.`);
                        } else if (prefix.length < 4) {
                            warnings.push(
                                `PubMed requires at least 4 characters before '*' ('${val}'). This truncation may fail or be treated literally in PubMed.`
                            );
                            differences.push(`Short truncation '${val}' (< 4 letters) may be rejected by PubMed.`);
                        }
                    }

                    if (val.includes('?')) {
                        warnings.push(`PubMed does not support single-character '?' wildcards ('${val}').`);
                        differences.push(`Wildcard '?' in '${val}' is not supported in PubMed.`);
                    }

                    const tag = node.field === 'title' ? '[ti]' : (node.field === 'abstract' ? '[ab]' : '[tiab]');
                    return `${val}${tag}`;
                }

                if (node instanceof PhraseNode) {
                    const tag = node.field === 'title' ? '[ti]' : (node.field === 'abstract' ? '[ab]' : '[tiab]');
                    if (node.slop) {
                        // Proximity in PubMed: "phrase"[tiab:~N]
                        differences.push(`Proximity slop ~${node.slop} translated to PubMed proximity syntax.`);
                        return `"${node.value}"[tiab:~${node.slop}]`;
                    }
                    return `"${node.value}"${tag}`;
                }

                if (node instanceof NotNode) {
                    const inner = serializeNode(node.operand, 'NOT');
                    return `NOT ${inner}`;
                }

                if (node instanceof AndNode) {
                    const parts = node.children.map(child => serializeNode(child, 'AND'));
                    const joined = parts.join(' AND ');
                    return parentType && parentType !== 'AND' ? `(${joined})` : joined;
                }

                if (node instanceof OrNode) {
                    const parts = node.children.map(child => serializeNode(child, 'OR'));
                    const joined = parts.join(' OR ');
                    return parentType && parentType !== 'OR' ? `(${joined})` : joined;
                }

                if (node instanceof GroupNode) {
                    return `(${serializeNode(node.child)})`;
                }

                return '';
            }

            let query = serializeNode(ast);
            if (ast instanceof AndNode || ast instanceof OrNode) {
                query = `(${query})`;
            }

            // Append year filter if present
            if (context.start_year || context.end_year) {
                const start = context.start_year || 1800;
                const end = context.end_year || new Date().getFullYear();
                query += ` AND ${start}:${end}[dp]`;
                differences.push(`Publication year filter mapped to PubMed Date of Publication [dp] range (${start}:${end}).`);
            }

            // Check unparenthesized mixed boolean
            if (context.hasUnparenthesizedMixedBool) {
                warnings.push(
                    'Your BIP! query mixed AND and OR without parentheses. Explicit parentheses were added per standard precedence.'
                );
                differences.push(
                    'PubMed parses mixed operators strictly left-to-right when unparenthesized. Explicit grouping parentheses were enforced.'
                );
            }

            // Omitted filters note
            if (context.hasImpactFilter || context.hasSpaceAnnotations) {
                differences.push(
                    'BIP! impact indicator thresholds and community annotations have no equivalent in PubMed and were omitted.'
                );
            }

            return { query, differences, warnings };
        }
    }

    /**
     * Serializer for OpenAlex (OQL)
     */
    class OpenAlexSerializer {
        static serialize(ast, context = {}) {
            const differences = [];
            const warnings = [];

            differences.push(
                'BIP! Finder searches title, abstract, and authors by default; OpenAlex searches title and abstract (with ... in the title or abstract).'
            );

            function serializeSearchNode(node, parentType = null) {
                if (!node) {
                    return '';
                }

                if (node instanceof TermNode) {
                    const val = node.value;

                    // OpenAlex wildcard rules
                    if (val.includes('*')) {
                        const parts = val.split('*');
                        const prefix = parts[0] || '';
                        if (prefix.length === 0) {
                            warnings.push(`OpenAlex rejects leading wildcards ('${val}').`);
                            differences.push(`Leading wildcard in '${val}' is not allowed in OpenAlex OQL.`);
                        } else if (prefix.length < 3) {
                            warnings.push(
                                `OpenAlex requires at least 3 letters before '*' ('${val}'). This wildcard will be rejected.`
                            );
                            differences.push(`Wildcard '${val}' has fewer than 3 leading letters and is invalid in OpenAlex.`);
                        }
                    }

                    return val;
                }

                if (node instanceof PhraseNode) {
                    differences.push(
                        `In OpenAlex OQL, exact quoted phrase "${node.value}" runs unstemmed.`
                    );
                    return `"${node.value}"`;
                }

                if (node instanceof NotNode) {
                    const inner = serializeSearchNode(node.operand, 'NOT');
                    return `NOT ${inner}`;
                }

                if (node instanceof AndNode) {
                    const parts = node.children.map(child => serializeSearchNode(child, 'AND'));
                    const joined = parts.join(' AND ');
                    return parentType && parentType !== 'AND' ? `(${joined})` : joined;
                }

                if (node instanceof OrNode) {
                    const parts = node.children.map(child => serializeSearchNode(child, 'OR'));
                    const joined = parts.join(' OR ');
                    return parentType && parentType !== 'OR' ? `(${joined})` : joined;
                }

                if (node instanceof GroupNode) {
                    return `(${serializeSearchNode(node.child)})`;
                }

                return '';
            }

            const searchPart = serializeSearchNode(ast);

            // Construct OQL sentence format
            let oql = 'get works';

            // Open access adjective
            if (context.is_oa && context.is_oa.length === 1 && String(context.is_oa[0]) === '1') {
                oql = 'get open access works';
                differences.push('Open Access filter mapped to OpenAlex OQL "open access works".');
            }

            // Year range
            if (context.start_year && context.end_year) {
                if (context.start_year === context.end_year) {
                    oql += ` from ${context.start_year}`;
                } else {
                    // En-dash for range per OQL spec
                    oql += ` from ${context.start_year}\u2013${context.end_year}`;
                }
                differences.push(`Year range mapped to OpenAlex time phrase.`);
            } else if (context.start_year) {
                oql += ` since ${context.start_year}`;
                differences.push(`Start year mapped to OpenAlex 'since ${context.start_year}'.`);
            } else if (context.end_year) {
                oql += ` through ${context.end_year}`;
                differences.push(`End year mapped to OpenAlex 'through ${context.end_year}'.`);
            }

            // Boolean search condition
            if (searchPart) {
                oql += ` with (${searchPart}) in the title or abstract`;
            }

            // Type filter
            if (context.type && context.type.length > 0) {
                const types = context.type.map(t => String(t));
                if (types.includes('0') && types.length === 1) {
                    oql += ` where type is [article](article)`;
                    differences.push('Publication type mapped to OpenAlex article type.');
                }
            }

            if (context.hasUnparenthesizedMixedBool) {
                warnings.push(
                    'Your BIP! query mixed AND and OR without parentheses. In OQL, explicit parentheses were added.'
                );
                differences.push(
                    'In OQL, AND binds tighter than OR. Explicit parentheses were written to guarantee exact grouping.'
                );
            }

            if (context.hasImpactFilter || context.hasSpaceAnnotations) {
                differences.push(
                    'BIP! citation impact indicator tiers and community space annotations are unique to BIP! Finder and omitted from OQL.'
                );
            }

            return {
                query: oql,
                differences,
                warnings,
            };
        }
    }

    /**
     * Serializer for Scopus
     */
    class ScopusSerializer {
        static serialize(ast, context = {}) {
            const differences = [];
            const warnings = [];

            differences.push(
                'BIP! Finder searches title, abstract, and authors; Scopus TITLE-ABS searches title and abstract (TITLE-ABS-KEY would also include indexing terms).'
            );
            differences.push(
                'In Scopus, double quotes "..." also match plurals and spelling variants (loose phrase). Use curly braces {...} in Scopus if strict verbatim matching is required.'
            );

            function serializeNode(node, parentType = null) {
                if (!node) {
                    return '';
                }

                if (node instanceof TermNode) {
                    return node.value;
                }

                if (node instanceof PhraseNode) {
                    if (node.slop) {
                        // In Scopus: W/n operator
                        const words = node.value.split(/\s+/);
                        if (words.length === 2) {
                            return `(${words[0]} W/${node.slop} ${words[1]})`;
                        }
                    }
                    return `"${node.value}"`;
                }

                if (node instanceof NotNode) {
                    const inner = serializeNode(node.operand, 'NOT');
                    return `AND NOT ${inner}`;
                }

                if (node instanceof AndNode) {
                    const parts = node.children.map(child => serializeNode(child, 'AND'));
                    const joined = parts.join(' AND ');
                    return parentType && parentType !== 'AND' ? `(${joined})` : joined;
                }

                if (node instanceof OrNode) {
                    const parts = node.children.map(child => serializeNode(child, 'OR'));
                    const joined = parts.join(' OR ');
                    return parentType && parentType !== 'OR' ? `(${joined})` : joined;
                }

                if (node instanceof GroupNode) {
                    return `(${serializeNode(node.child)})`;
                }

                return '';
            }

            const searchPart = serializeNode(ast);
            let query = `TITLE-ABS((${searchPart}))`;

            // Year filters in Scopus: PUBYEAR
            if (context.start_year && context.end_year) {
                if (context.start_year === context.end_year) {
                    query += ` AND PUBYEAR = ${context.start_year}`;
                } else {
                    query += ` AND PUBYEAR > ${context.start_year - 1} AND PUBYEAR < ${context.end_year + 1}`;
                }
                differences.push(`Publication years mapped to Scopus PUBYEAR conditions.`);
            } else if (context.start_year) {
                query += ` AND PUBYEAR > ${context.start_year - 1}`;
                differences.push(`Start year mapped to PUBYEAR > ${context.start_year - 1}.`);
            } else if (context.end_year) {
                query += ` AND PUBYEAR < ${context.end_year + 1}`;
                differences.push(`End year mapped to PUBYEAR < ${context.end_year + 1}.`);
            }

            if (context.hasUnparenthesizedMixedBool) {
                warnings.push('Your BIP! query mixed AND and OR without parentheses.');
                differences.push(
                    'Scopus groups OR first, and AND NOT last. Explicit parentheses have been added to prevent unexpected precedence.'
                );
            }

            if (context.hasImpactFilter || context.hasSpaceAnnotations) {
                differences.push('BIP! impact indicator tiers have no equivalent in Scopus and were omitted.');
            }

            return { query, differences, warnings };
        }
    }

    /**
     * Serializer for Web of Science
     */
    class WebOfScienceSerializer {
        static serialize(ast, context = {}) {
            const differences = [];
            const warnings = [];

            differences.push(
                'Web of Science has no combined title+abstract field; the search is expanded into TI=(...) OR AB=(...).'
            );
            differences.push(
                'If you also wish to search Author Keywords and Keywords Plus, use TS=(...) (Topic search) instead.'
            );

            function serializeNode(node, parentType = null) {
                if (!node) {
                    return '';
                }

                if (node instanceof TermNode) {
                    const val = node.value;
                    if (val.includes('*')) {
                        const parts = val.split('*');
                        if ((parts[0] || '').length < 3) {
                            warnings.push(
                                `Web of Science requires at least 3 characters before wildcard '*' ('${val}').`
                            );
                            differences.push(`Short wildcard '${val}' may be rejected in Web of Science.`);
                        }
                    }
                    return val;
                }

                if (node instanceof PhraseNode) {
                    if (node.slop) {
                        const words = node.value.split(/\s+/);
                        if (words.length === 2) {
                            return `(${words[0]} NEAR/${node.slop} ${words[1]})`;
                        }
                    }
                    return `"${node.value}"`;
                }

                if (node instanceof NotNode) {
                    const inner = serializeNode(node.operand, 'NOT');
                    return `NOT ${inner}`;
                }

                if (node instanceof AndNode) {
                    const parts = node.children.map(child => serializeNode(child, 'AND'));
                    const joined = parts.join(' AND ');
                    return parentType && parentType !== 'AND' ? `(${joined})` : joined;
                }

                if (node instanceof OrNode) {
                    const parts = node.children.map(child => serializeNode(child, 'OR'));
                    const joined = parts.join(' OR ');
                    return parentType && parentType !== 'OR' ? `(${joined})` : joined;
                }

                if (node instanceof GroupNode) {
                    return `(${serializeNode(node.child)})`;
                }

                return '';
            }

            const searchPart = serializeNode(ast);
            let query = `(TI=(${searchPart}) OR AB=(${searchPart}))`;

            // Year filter
            if (context.start_year && context.end_year) {
                if (context.start_year === context.end_year) {
                    query += ` AND PY=${context.start_year}`;
                } else {
                    query += ` AND PY=${context.start_year}-${context.end_year}`;
                }
                differences.push(`Year range mapped to Web of Science PY=YYYY-YYYY.`);
            } else if (context.start_year) {
                query += ` AND PY>=${context.start_year}`;
                differences.push(`Start year mapped to PY>=${context.start_year}.`);
            } else if (context.end_year) {
                query += ` AND PY<=${context.end_year}`;
                differences.push(`End year mapped to PY<=${context.end_year}.`);
            }

            if (context.hasUnparenthesizedMixedBool) {
                warnings.push('Your BIP! query mixed AND and OR without parentheses.');
                differences.push(
                    'Web of Science evaluates NOT before AND before OR. Explicit parentheses have been preserved.'
                );
            }

            if (context.hasImpactFilter || context.hasSpaceAnnotations) {
                differences.push('BIP! impact indicator tiers have no equivalent in Web of Science and were omitted.');
            }

            return { query, differences, warnings };
        }
    }

    // =========================================================================
    // 6. Methods Record & Haddaway JSON Serializers
    // =========================================================================

    function formatSearchTimestamp(d) {
        const dateObj = (d instanceof Date && !isNaN(d.getTime())) ? d : new Date();
        const pad = n => String(n).padStart(2, '0');
        const YYYY = dateObj.getFullYear();
        const MM = pad(dateObj.getMonth() + 1);
        const DD = pad(dateObj.getDate());
        const hh = pad(dateObj.getHours());
        const mm = pad(dateObj.getMinutes());
        const ss = pad(dateObj.getSeconds());

        const offsetMin = -dateObj.getTimezoneOffset();
        const sign = offsetMin >= 0 ? '+' : '-';
        const offsetH = pad(Math.floor(Math.abs(offsetMin) / 60));
        const offsetM = pad(Math.abs(offsetMin) % 60);
        const tzString = `UTC${sign}${offsetH}:${offsetM}`;

        return `${YYYY}-${MM}-${DD} ${hh}:${mm}:${ss} (${tzString})`;
    }

    class MethodsRecordSerializer {
        static serialize(context = {}) {
            const lines = [];
            const divider = '================================================================================';

            lines.push(divider);
            lines.push('SEARCH STRATEGY REPORT (PRISMA-S)');
            lines.push(divider);
            lines.push(`Database / Search Engine: BIP! Finder (https://bip.imsi.athenarc.gr)`);
            lines.push(`Date & Time of Search:   ${context.searchTimestamp || formatSearchTimestamp()}`);
            lines.push(`Total Results Retrieved: ${context.totalResults ? context.totalResults.toLocaleString() : '0'}`);
            lines.push('');
            lines.push('DATA SOURCE & SNAPSHOT');
            lines.push(`Knowledge Base:          OpenAIRE Graph ${context.openaireGraphVersion || 'v6.0.0'}`);
            if (context.dataSnapshotDate) {
                lines.push(`Index Snapshot Date:     ${context.dataSnapshotDate}`);
            }
            lines.push('');
            lines.push('SEARCH QUERY (as executed)');
            lines.push(context.query || '(empty query)');
            lines.push('');
            lines.push('ACTIVE FILTERS');

            let filterCount = 0;

            if (context.start_year || context.end_year) {
                filterCount++;
                const start = context.start_year || 'Earliest';
                const end = context.end_year || 'Latest';
                lines.push(`- Publication Years:     ${start} to ${end}`);
            }

            if (context.type && context.type.length > 0) {
                filterCount++;
                lines.push(`- Research Product Type: ${context.type.join(', ')}`);
            }

            if (context.is_oa && context.is_oa.length > 0) {
                filterCount++;
                lines.push(`- Open Access / Access:  ${context.is_oa.join(', ')}`);
            }

            if (context.pubmed_types && context.pubmed_types.length > 0) {
                filterCount++;
                lines.push(`- NLM / PubMed Types:    ${context.pubmed_types.join(', ')}`);
            }

            if (context.topics && context.topics.length > 0) {
                filterCount++;
                lines.push(`- Topics / Concepts:     ${context.topics.join(', ')}`);
            }

            if (context.influence && context.influence !== 'all') {
                filterCount++;
                lines.push(`- Influence Tier:        ${context.influence}`);
            }

            if (context.popularity && context.popularity !== 'all') {
                filterCount++;
                lines.push(`- Popularity Tier:       ${context.popularity}`);
            }

            if (context.impulse && context.impulse !== 'all') {
                filterCount++;
                lines.push(`- Impulse Tier:          ${context.impulse}`);
            }

            if (context.cc && context.cc !== 'all') {
                filterCount++;
                lines.push(`- Citation Count Tier:   ${context.cc}`);
            }

            if (context.ordering) {
                lines.push(`- Ranking Metric:        ${context.ordering}`);
            }

            if (filterCount === 0) {
                lines.push('- (No additional filters applied)');
            }

            lines.push('');
            lines.push('SEARCH LOGIC & RANKING NOTE');
            lines.push(
                'BIP! Finder matches research works according to Boolean query terms and filters. ' +
                'Impact-based ranking (popularity, influence, impulse, citation count) determines ' +
                'the display order but does not alter which works match. The search strategy defines ' +
                'a complete result set, not a top-k list.'
            );
            lines.push(divider);

            return lines.join('\n');
        }
    }

    class HaddawayJsonSerializer {
        static serialize(context = {}) {
            const today = new Date().toISOString().split('T')[0];
            const data = {
                platform: 'BIP! Finder',
                database: [`OpenAIRE Graph ${context.openaireGraphVersion || 'v6.0.0'}`],
                search_string: context.query || '',
                date: {
                    search_conducted: today,
                    search_timestamp: context.searchTimestamp || formatSearchTimestamp(),
                    data_snapshot: context.dataSnapshotDate || '2026-10-08',
                },
                results_count: context.totalResults || 0,
                record_info: {
                    source: 'BIP! Finder automated export',
                    url: 'https://bip.imsi.athenarc.gr',
                    specification: 'Haddaway et al. (2022), Campbell Systematic Reviews 18(4): e1288',
                    ranking_note: (
                        "BIP! Finder's impact-based ranking orders results but does not alter which works match. " +
                        'The strategy defines a set, not a top-k list.'
                    ),
                },
                filters: {
                    start_year: context.start_year || null,
                    end_year: context.end_year || null,
                    type: context.type || [],
                    is_oa: context.is_oa || [],
                    pubmed_types: context.pubmed_types || [],
                    topics: context.topics || [],
                    impact: {
                        influence: context.influence || 'all',
                        popularity: context.popularity || 'all',
                        impulse: context.impulse || 'all',
                        citation_count: context.cc || 'all',
                        ordering: context.ordering || 'popularity',
                    },
                },
                authors: [],
            };

            return {
                object: data,
                json: JSON.stringify(data, null, 2),
            };
        }
    }

    // =========================================================================
    // 7. Master Exporter Coordinator
    // =========================================================================

    class Exporter {
        static exportAll(queryStr, rawContext = {}) {
            const parser = new Parser(queryStr);
            const ast = parser.parse();

            const context = Object.assign({}, rawContext, {
                query: queryStr,
                hasUnparenthesizedMixedBool: parser.hasUnparenthesizedMixedBool,
                hasImpactFilter: (
                    (rawContext.influence && rawContext.influence !== 'all') ||
                    (rawContext.popularity && rawContext.popularity !== 'all') ||
                    (rawContext.impulse && rawContext.impulse !== 'all') ||
                    (rawContext.cc && rawContext.cc !== 'all')
                ),
                hasSpaceAnnotations: Boolean(rawContext.annotations && rawContext.annotations.length > 0),
            });

            const inspection = QueryInspector.inspect(ast);

            const pubmed = PubMedSerializer.serialize(ast, context);
            const openalex = OpenAlexSerializer.serialize(ast, context);
            const scopus = ScopusSerializer.serialize(ast, context);
            const wos = WebOfScienceSerializer.serialize(ast, context);
            const methodsRecord = MethodsRecordSerializer.serialize(context);
            const haddaway = HaddawayJsonSerializer.serialize(context);

            return {
                ast,
                inspection,
                methodsRecord,
                haddaway,
                translations: {
                    pubmed,
                    openalex,
                    scopus,
                    wos,
                },
                warnings: [
                    ...pubmed.warnings,
                    ...openalex.warnings,
                    ...scopus.warnings,
                    ...wos.warnings,
                ],
            };
        }
    }

    // =========================================================================
    // 8. Client UI Handler (Browser environment)
    // =========================================================================

    function initUI() {
        if (typeof document === 'undefined') {
            return;
        }

        // Helper to copy text to clipboard with button feedback
        function copyTextToClipboard(text, buttonElement) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    showCopyFeedback(buttonElement);
                }).catch(() => {
                    fallbackCopyText(text, buttonElement);
                });
            } else {
                fallbackCopyText(text, buttonElement);
            }
        }

        function fallbackCopyText(text, buttonElement) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.top = '0';
            textArea.style.left = '0';
            textArea.style.position = 'fixed';
            textArea.style.opacity = '0';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            try {
                document.execCommand('copy');
                showCopyFeedback(buttonElement);
            } catch (err) {
                // Ignore
            }
            document.body.removeChild(textArea);
        }

        function showCopyFeedback(btn) {
            if (!btn) {
                return;
            }
            const $btn = $(btn);
            const originalHtml = $btn.html();
            $btn.html('<i class="fa fa-check text-success"></i> Copied!');
            $btn.addClass('btn-success').removeClass('btn-default');
            setTimeout(() => {
                $btn.html(originalHtml);
                $btn.removeClass('btn-success').addClass('btn-default');
            }, 2000);
        }

        // Trigger export modal
        $(document).on('click', '.export-search-strategy-trigger', e => {
            e.preventDefault();

            // Extract current query from search input
            const $searchInput = $('#search-form input[name*="keywords"]');
            const searchVal = $searchInput.val();
            const query = typeof searchVal === 'string' ? searchVal.trim() : String(searchVal || '').trim();

            // Gather context from page
            const startYearVal = parseInt(String($('#start_year_input').val() || ''), 10) || 0;
            const endYearVal = parseInt(String($('#end_year_input').val() || ''), 10) || 0;

            const selectedTypes = [];
            $('input[name*="type"]:checked').each(function () {
                const label = $(this).closest('label').text().trim();
                selectedTypes.push(label || $(this).val());
            });

            const selectedOa = [];
            $('input[name*="is_oa"]:checked').each(function () {
                const label = $(this).closest('label').text().trim();
                selectedOa.push(label || $(this).val());
            });

            // Total results from header if available
            let totalCount = 0;
            const $resultsHdr = $('.results-header');
            if ($resultsHdr.length) {
                const text = $resultsHdr.text().replace(/,/g, '');
                const m = text.match(/(\d+)\s+results/i);
                if (m && m[1]) {
                    totalCount = parseInt(m[1], 10);
                }
            }

            const context = {
                start_year: startYearVal,
                end_year: endYearVal,
                type: selectedTypes,
                is_oa: selectedOa,
                totalResults: totalCount,
                searchTimestamp: formatSearchTimestamp(),
                openaireGraphVersion: 'v6.0.0',
                dataSnapshotDate: '2026-10-08',
            };

            const result = Exporter.exportAll(query, context);
            populateExportModal(result, null);
        });

        function populateExportModal(result, finderUrl) {
            // Populate Modal UI
            $('#export-methods-pre').text(result.methodsRecord);
            $('#export-pubmed-pre').text(result.translations.pubmed.query);
            $('#export-openalex-pre').text(result.translations.openalex.query);
            $('#export-scopus-pre').text(result.translations.scopus.query);
            $('#export-wos-pre').text(result.translations.wos.query);

            // Differences render
            renderDifferences('#export-pubmed-diff', result.translations.pubmed.differences, result.translations.pubmed.warnings);
            renderDifferences('#export-openalex-diff', result.translations.openalex.differences, result.translations.openalex.warnings);
            renderDifferences('#export-scopus-diff', result.translations.scopus.differences, result.translations.scopus.warnings);
            renderDifferences('#export-wos-diff', result.translations.wos.differences, result.translations.wos.warnings);

            // Store JSON data on download button
            $('#export-download-json-btn').data('json-content', result.haddaway.json);

            // Configure Finder re-run button
            if (finderUrl) {
                $('#export-search-again-btn').attr('href', finderUrl).show();
            } else {
                $('#export-search-again-btn').hide();
            }

            // Show modal
            $('#exportSearchStrategyModal').modal('show');
        }

        function buildFinderSearchUrl(searchParams) {
            const baseUrl = (typeof window.appBaseUrl === 'string')
                ? window.appBaseUrl
                : ((typeof appBaseUrl === 'string') ? appBaseUrl : '');
            const target = `${baseUrl }/site/index`;
            if (!searchParams) {
                return target;
            }
            const clean = {};
            Object.keys(searchParams).forEach(k => {
                const v = searchParams[k];
                if (v !== null && v !== undefined && v !== '' && !(Array.isArray(v) && v.length === 0)) {
                    clean[k] = v;
                }
            });
            const qs = $.param(clean);
            return target + (qs ? `?${ qs}` : '');
        }

        function gatherCurrentSearchStrategy() {
            const $searchInput = $('#search-form input[name*="keywords"]');
            const searchVal = $searchInput.val();
            const query = typeof searchVal === 'string' ? searchVal.trim() : String(searchVal || '').trim();

            const startYearVal = parseInt(String($('#start_year_input').val() || ''), 10) || 0;
            const endYearVal = parseInt(String($('#end_year_input').val() || ''), 10) || 0;

            const selectedTypes = [];
            $('input[name*="type"]:checked').each(function () {
                const label = $(this).closest('label').text().trim();
                selectedTypes.push(label || $(this).val());
            });

            const selectedOa = [];
            $('input[name*="is_oa"]:checked').each(function () {
                const label = $(this).closest('label').text().trim();
                selectedOa.push(label || $(this).val());
            });

            let totalCount = 0;
            const $resultsHdr = $('.results-header');
            if ($resultsHdr.length) {
                const text = $resultsHdr.text().replace(/,/g, '');
                const m = text.match(/(\d+)\s+results/i);
                if (m && m[1]) {
                    totalCount = parseInt(m[1], 10);
                }
            }

            const context = {
                start_year: startYearVal,
                end_year: endYearVal,
                type: selectedTypes,
                is_oa: selectedOa,
                totalResults: totalCount,
                searchTimestamp: formatSearchTimestamp(),
                openaireGraphVersion: 'v6.0.0',
                dataSnapshotDate: '2026-10-08',
            };

            const searchParams = {};
            const formData = $('#search-form').serializeArray();
            formData.forEach(item => {
                if (!item.name || item.value === '' || item.name === '_csrf') {
                    return;
                }
                let key = item.name;
                const match = key.match(/\[([^\]]+)\]/);
                if (match) {
                    key = match[1];
                }
                if (searchParams[key]) {
                    if (Array.isArray(searchParams[key])) {
                        searchParams[key].push(item.value);
                    } else {
                        searchParams[key] = [searchParams[key], item.value];
                    }
                } else {
                    searchParams[key] = item.value;
                }
            });

            const finderUrl = buildFinderSearchUrl(searchParams);

            return {
                query,
                context,
                search_params: searchParams,
                finder_url: finderUrl,
            };
        }

        // View search strategy from a Reading List header
        $(document).on('click', '.reading-list-strategy-trigger', function (e) {
            e.preventDefault();
            const raw = $(this).attr('data-strategy') || $(this).data('strategy');
            if (!raw) {
                return;
            }
            let strategy = raw;
            if (typeof strategy === 'string') {
                try {
                    strategy = JSON.parse(strategy);
                } catch (err) {
                    return;
                }
            }
            if (!strategy || !strategy.query) {
                return;
            }

            const result = Exporter.exportAll(strategy.query, strategy.context || {});
            const finderUrl = strategy.finder_url
                || (strategy.search_params ? buildFinderSearchUrl(strategy.search_params) : null);
            populateExportModal(result, finderUrl);
        });

        // Trigger Save results to BIP! Library modal
        $(document).on('click', '.save-results-library-trigger', e => {
            e.preventDefault();
            $('#save-library-error-msg').hide().empty();
            $('#save-library-loading').hide();
            $('#save-library-success').hide();
            $('#save-library-form-container').show();
            $('#save-library-submit-btn').show().prop('disabled', false);
            $('#save-library-cancel-btn').text('Cancel');

            const $resultsHdr = $('.results-header');
            if ($resultsHdr.length) {
                const text = $resultsHdr.text().replace(/,/g, '');
                const m = text.match(/(\d+)\s+results/i);
                if (m && m[1]) {
                    $('#save-library-count').text(Number(m[1]).toLocaleString());
                }
            }

            $('#saveResultsToLibraryModal').modal('show');
        });

        // Submit Save results to BIP! Library
        $(document).on('click', '#save-library-submit-btn', () => {
            const title = String($('#save-library-list-title').val() || '').trim();
            if (!title) {
                $('#save-library-error-msg').text('Please enter a title for the reading list.').show();
                $('#save-library-list-title').focus();
                return;
            }

            const description = String($('#save-library-list-description').val() || '').trim();
            const strategy = gatherCurrentSearchStrategy();

            $('#save-library-error-msg').hide().empty();
            $('#save-library-form-container').hide();
            $('#save-library-submit-btn').prop('disabled', true).hide();
            $('#save-library-loading').show();

            const postData = {
                title,
                description,
                search_strategy: JSON.stringify(strategy),
            };

            const formSerialized = $('#search-form').serializeArray();
            formSerialized.forEach(item => {
                if (item.name && item.name !== '_csrf' && !(item.name in postData)) {
                    postData[item.name] = item.value;
                }
            });

            const token = $('meta[name="csrf-token"]').attr('content') ||
                (window.yii && window.yii.getCsrfToken ? window.yii.getCsrfToken() : '');
            if (token) {
                postData._csrf = token;
            }

            let queryString = window.location.search || '';
            if (!queryString && strategy && strategy.bip_finder && strategy.bip_finder.query) {
                const params = {
                    keywords: strategy.bip_finder.query,
                };
                if (strategy.bip_finder.filters) {
                    if (strategy.bip_finder.filters.start_year) {
                        params.start_year = strategy.bip_finder.filters.start_year;
                    }
                    if (strategy.bip_finder.filters.end_year) {
                        params.end_year = strategy.bip_finder.filters.end_year;
                    }
                }
                queryString = `?${ $.param(params)}`;
            }
            const spaceVal = $('#space_url_suffix').val();
            if (spaceVal && !queryString.includes('space_url_suffix=')) {
                const joinChar = queryString ? '&' : '?';
                queryString = `${queryString}${joinChar}space_url_suffix=${encodeURIComponent(spaceVal)}`;
            }

            const baseUrl = (typeof window.appBaseUrl === 'string')
                ? window.appBaseUrl
                : ((typeof appBaseUrl === 'string') ? appBaseUrl : '');

            $.ajax({
                url: `${baseUrl }/site/ajax-save-search-results-to-list${queryString}`,
                type: 'POST',
                dataType: 'json',
                data: postData,
            }).done(res => {
                $('#save-library-loading').hide();
                if (res && res.success) {
                    $('#save-library-success-title').text(res.list_title || title);
                    $('#save-library-success-count').text(res.count ? Number(res.count).toLocaleString() : '');
                    $('#save-library-open-list-btn').attr('href', res.url || (`${baseUrl }/library/list/${ res.list_id}`));
                    $('#save-library-success').show();
                    $('#save-library-cancel-btn').text('Close');
                } else {
                    $('#save-library-form-container').show();
                    $('#save-library-submit-btn').show().prop('disabled', false);
                    $('#save-library-error-msg').text(res && res.error ? res.error : 'Failed to save results.').show();
                }
            }).fail(xhr => {
                $('#save-library-loading').hide();
                $('#save-library-form-container').show();
                $('#save-library-submit-btn').show().prop('disabled', false);
                const msg = (xhr.responseJSON && xhr.responseJSON.error) || 'A network error occurred. Please try again.';
                $('#save-library-error-msg').text(msg).show();
            });
        });

        function renderDifferences(containerSelector, differences, warnings) {
            const $container = $(containerSelector);
            $container.empty();

            if (warnings && warnings.length > 0) {
                const $warnBox = $('<div class="alert alert-warning" style="margin-bottom: 10px; padding: 8px 12px; font-size: 0.9em;"></div>');
                $warnBox.append('<strong><i class="fa fa-exclamation-triangle"></i> Notice:</strong><ul style="margin: 4px 0 0 18px; padding: 0;"></ul>');
                const $ul = $warnBox.find('ul');
                warnings.forEach(w => $ul.append($('<li></li>').text(w)));
                $container.append($warnBox);
            }

            if (differences && differences.length > 0) {
                const $diffBox = $('<div class="differences-box" style="background: #f8f9fa; border-left: 3px solid #17a2b8; padding: 8px 12px; margin-top: 8px; font-size: 0.88em;"></div>');
                $diffBox.append('<strong><i class="fa fa-info-circle text-info"></i> Differences from BIP! Finder:</strong><ul style="margin: 4px 0 0 18px; padding: 0;"></ul>');
                const $ul = $diffBox.find('ul');
                differences.forEach(d => $ul.append($('<li></li>').text(d)));
                $container.append($diffBox);
            }
        }

        // Copy button clicks
        $(document).on('click', '.export-copy-btn', function () {
            const targetSelector = $(this).data('target');
            const textToCopy = $(targetSelector).text();
            copyTextToClipboard(textToCopy, this);
        });

        // Download JSON button click
        $(document).on('click', '#export-download-json-btn', function () {
            const jsonStr = $(this).data('json-content') || '{}';
            const blob = new Blob([jsonStr], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'bip-finder-search-strategy.json';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        });

        // Dynamic visibility toggle for the search strategy button
        function updateExportButtonVisibility() {
            const $searchInput = $('#keywords, input[name="keywords"], .search-box').first();
            const hasQuery = $searchInput.length > 0 && String($searchInput.val() || '').trim().length > 0;
            const $btns = $('.export-search-strategy-btn');
            if (hasQuery) {
                $btns.css('display', 'inline-flex');
            } else {
                $btns.hide();
            }
        }

        $(document).on('input keyup change paste search', '#keywords, input[name="keywords"], .search-box', updateExportButtonVisibility);
        $(document).on('reset', '#search-form', () => {
            setTimeout(updateExportButtonVisibility, 50);
        });

        // Run initial check
        updateExportButtonVisibility();
    }

    // Auto-initialize when document is ready in browser
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(() => {
            initUI();
        });
    }

    // Public API
    return {
        AST: {
            TermNode,
            PhraseNode,
            NotNode,
            AndNode,
            OrNode,
            GroupNode,
        },
        Tokenizer,
        Parser,
        QueryInspector,
        PubMedSerializer,
        OpenAlexSerializer,
        ScopusSerializer,
        WebOfScienceSerializer,
        MethodsRecordSerializer,
        HaddawayJsonSerializer,
        formatSearchTimestamp,
        Exporter,
        initUI,
    };
}));
