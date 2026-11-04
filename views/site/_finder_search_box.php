<?php

/**
 * Shared Finder keywords search input.
 *
 * @var \yii\widgets\ActiveForm $form
 * @var \app\models\SearchForm $model
 * @var array $fieldOptions
 * @var array $keywords_params
 */
?>
<div class="search-input-wrapper bip-search-box">
    <div class="has-search">
        <?= $form->field($model, 'keywords', $fieldOptions)->input('search', $keywords_params) ?>
        <!-- class sr-only instead of hidden because of Safari browser -->
        <input type="submit" class="sr-only" hidefocus="true" tabindex="-1">
    </div>
</div>
