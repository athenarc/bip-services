<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\helpers\Html;

/**
 * SignupForm is the model behind the sign up form.
 *
 * @property User|null $user This property is read-only.
 */
class SignupForm extends Model {
    public $username;

    public $password;

    public $password_repeat;

    public $email;

    public $rememberMe = true;

    public $postMsg;

    public $captcha;

    public $auth_provider;

    public $auth_id;

    /** @var bool ORCID signup only: also create BIP! Scholar profile */
    public $create_scholar_profile = false;

    private $_user = false;

    /**
     * @return array the validation rules.
     */
    public function rules() {
        $passwordWhen = function ($model) {
            return empty($model->auth_id);
        };
        $passwordWhenClient = "function (attribute, value) {
                return !$('#" . Html::getInputId($this, 'auth_id') . "').val();
            }";

        return [
            ['username', 'trim'],
            ['username', 'required'],
            ['username', 'string', 'min' => 3, 'max' => 30],
            ['username', 'match', 'pattern' => '/^[a-zA-Z0-9._-]+$/',
                'message' => 'Username may only contain letters, numbers, dots, underscores and hyphens.'],
            ['username', 'unique', 'targetClass' => User::class, 'message' => 'This username has already been taken.'],

            ['email', 'filter', 'filter' => function ($value) {
                return mb_strtolower(trim((string) $value));
            }],
            ['email', 'required', 'message' => 'Email cannot be blank'],
            ['email', 'email'],
            ['email', 'string', 'max' => 50],
            ['email', 'unique', 'targetClass' => User::class, 'message' => 'Email already exists.'],

            ['password', 'required', 'when' => $passwordWhen, 'whenClient' => $passwordWhenClient],
            ['password', 'string', 'min' => User::PASSWORD_MIN_LENGTH, 'when' => $passwordWhen, 'whenClient' => $passwordWhenClient],
            ['password_repeat', 'required', 'when' => $passwordWhen, 'whenClient' => $passwordWhenClient],
            ['password_repeat', 'compare', 'compareAttribute' => 'password', 'message' => 'Passwords do not match.',
                'when' => $passwordWhen, 'whenClient' => $passwordWhenClient],

            ['rememberMe', 'boolean'],
            ['create_scholar_profile', 'boolean'],

            ['captcha', 'required'],
            ['captcha', 'captcha'],

            ['auth_id', 'string'],
            ['auth_provider', 'string'],
            ['auth_id', 'validateAuthId'],
        ];
    }

    /**
     * @return array customized attribute labels
     */
    public function attributeLabels() {
        return [
            'captcha' => 'Verification Code',
            'auth_provider' => 'Provider',
            'auth_id' => 'Identifier',
            'password_repeat' => 'Confirm password',
            'create_scholar_profile' => 'Also create a BIP! Scholar profile',
        ];
    }

    public function validateAuthId($attribute, $params) {
        $session_auth_id = Yii::$app->session->get('auth_id');

        if ($this->auth_id !== $session_auth_id) {
            $this->addError($attribute, 'Invalid ID: Please authenticate through ' . $this->auth_provider . '.');
        }
    }

    /**
     * Sign up the user (unverified email until they click the mail link).
     *
     * @return User|null
     */
    public function signup() {
        if (! $this->validate()) {
            return null;
        }

        $user = new User();
        $user->username = $this->username;
        $user->email = $this->email;
        $user->auth_provider = $this->auth_provider ?: null;
        $user->auth_id = $this->auth_id ?: null;
        $user->role = User::ROLE_USER;
        $user->email_verified_at = null;
        $user->setPassword($this->password);
        $user->generateEmailVerificationToken();

        if (! $user->save()) {
            return null;
        }

        return $user;
    }

    /**
     * Finds user by [[username]].
     *
     * @return User|null
     */
    public function getUser() {
        if ($this->_user === false) {
            $this->_user = User::findByUsername($this->username);
        }

        return $this->_user;
    }
}
