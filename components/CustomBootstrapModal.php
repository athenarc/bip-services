<?php

/*
 * Custom bootstrap model used to load content with ajax for references/citations
 *
 * author: @Serafeim
 */

namespace app\components;

use yii\base\Widget;
use yii\bootstrap\BootstrapPluginAsset;
use yii\helpers\Html;
use yii\web\JqueryAsset;
use yii\web\View;

class CustomBootstrapModal extends Widget {
    public $id;

    /** Show a "Copy to clipboard" control (used by the BibTeX modal). */
    public $enableCopy = false;

    /** Loading message displayed while fetching modal contents. */
    public $loadingMessage = 'Loading (it may take a couple of seconds)...';

    public function init() {
        parent::init();

        $copyShow = $this->enableCopy ? 'true' : 'false';

        $js_code = <<<JS
        $(document).on('show.bs.modal', '#{$this->id}', function(e) {
          let link = $(e.relatedTarget);
          const \$modal = $(this);
          \$modal.find("#{$this->id}-title").html(link.attr("modal-title"));
          \$modal.data('bibtex-filename', link.attr("data-bibtex-filename") || 'bibtex.bib');
          \$modal.find("#{$this->id}-copy-wrapper").hide();
          \$modal.find("#{$this->id}-contents").hide().empty();
          \$modal.find("#{$this->id}-loading").addClass('is-visible');

          $.ajax({
            url: link.attr("href"),
            success: (result) => {
              if (result.search("DOI Not Found") != -1) {
                result = "An error has occurred while fetching BibTex for this article";
              }

              \$modal.find("#{$this->id}-loading").removeClass('is-visible');
              \$modal.find("#{$this->id}-contents").html(result).show();
              if ({$copyShow}) {
                \$modal.find("#{$this->id}-copy-wrapper").show();
              }
              StartPopover();
            },
            error: () => {
              \$modal.find("#{$this->id}-loading").removeClass('is-visible');
              \$modal.find("#{$this->id}-contents").html("An error has occurred while fetching papers from the database, please try again").show();
              \$modal.find("#{$this->id}-copy-wrapper").hide();
            }
          });
        });

        $(document).on('hidden.bs.modal', '#{$this->id}', function(e) {
          const \$modal = $(this);
          \$modal.find("#{$this->id}-contents").hide().empty();
          \$modal.find("#{$this->id}-loading").addClass('is-visible');
          \$modal.find("#{$this->id}-copy-wrapper").hide();
        });
JS;

        echo Html::script($js_code, ['type' => 'text/javascript']);

        if ($this->enableCopy) {
            $view = $this->getView();
            $view->registerJsFile('@web/js/bibtexCopy.js', [
                'position' => View::POS_END,
                'depends' => [JqueryAsset::class, BootstrapPluginAsset::class],
            ]);
        }
    }

    public function run() {
        return $this->render('custom_modal', [
            'id' => $this->id,
            'enableCopy' => $this->enableCopy,
            'loadingMessage' => $this->loadingMessage,
        ]);
    }
}
