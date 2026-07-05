<div class="modal modal-danger modal-danger-remove fade" id="removeRecipients" style="display: none">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button tabindex="0" type="button" class="close" data-dismiss="modal" aria-label="Close"><i class="lm lm-close"></i></button>
                <h5 class="modal-title">
                    {$LANG.support.removeRecipient}
                </h5>
            </div>
            <div class="modal-body">
                <p class="p-lg">{$rslang->trans('support.cc_recipients_tab.modal_desc')}</p>
            </div>
            <div class="modal-footer">
                <a tabindex="0" href="#" class="btn btn-danger delete-cc-email" data-email="" data-dismiss="modal">
                    {$LANG.confirm}
                </a>
                <button tabindex="0" type="button" class="btn btn-default" data-dismiss="modal">
                    {$LANG.cancel}
                </button>
            </div>
        </div>
    </div>
</div>