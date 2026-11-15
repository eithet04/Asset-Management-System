{{--
    PREVIEW: the on/off switches for the floating sidebar, smooth motion and the glass look.
    Choices are remembered per browser. Remove this component once a look is decided.
--}}
<details class="preview-switch" data-preview-switch>
    <summary>Preview</summary>
    <div class="preview-switch-panel">
        <label class="preview-option">
            <span>Floating sidebar<small>Rounded sidebar and top bar</small></span>
            <input type="checkbox" data-preview-option="sidebar" data-key="axora-preview-sidebar" data-on="float" data-off="classic">
        </label>
        <label class="preview-option">
            <span>Smooth motion<small>Page fades, sliding menus</small></span>
            <input type="checkbox" data-preview-option="motion" data-key="axora-preview-motion" data-on="smooth" data-off="off">
        </label>
        <label class="preview-option">
            <span>Glass look<small>Soft, see-through panels</small></span>
            <input type="checkbox" data-preview-option="look" data-key="axora-look" data-on="glass" data-off="classic">
        </label>
        <p>Only changes this browser. Turn all off to see the current design.</p>
    </div>
</details>
