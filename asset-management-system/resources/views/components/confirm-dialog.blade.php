{{--
    One shared confirmation dialog for the whole app.
    Add data-confirm="Message" to any <form> (or a submit button) and the
    dialog asks before the form is sent. Optional attributes:
    data-confirm-title, data-confirm-button, data-confirm-tone="primary".
    Without JavaScript the form simply submits.
--}}
<dialog class="ui-dialog ui-dialog-sm" id="confirm-dialog" data-confirm-dialog aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-message">
    <form method="dialog" class="ui-dialog-panel">
        <div class="ui-dialog-body ui-confirm-body">
            <span class="ui-confirm-icon"><x-icon name="alert" /></span>
            <div>
                <h2 class="ui-dialog-title" id="confirm-dialog-title" data-confirm-title>Are you sure?</h2>
                <p class="ui-dialog-description" id="confirm-dialog-message" data-confirm-message></p>
            </div>
        </div>
        <div class="ui-dialog-foot">
            <button class="ui-btn ui-btn-secondary" type="submit" value="cancel" autofocus>Cancel</button>
            <button class="ui-btn ui-btn-danger" type="submit" value="confirm" data-confirm-button>Confirm</button>
        </div>
    </form>
</dialog>
