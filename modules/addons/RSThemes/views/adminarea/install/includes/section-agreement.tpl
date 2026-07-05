<div class="section__agreement" data-lagom-install-license-agreement-container>
    <ul class="nav nav--md nav--h nav--tabs justify-content-center">
        <li class="nav__item is-active">
            <a class="nav__link" data-toggle="lu-tab" href="#lagom-license-agreement">
                <span class="nav__link-text">License Agreement</span>
            </a>
        </li>
        <li class="nav__item">
            <a class="nav__link" data-toggle="lu-tab" href="#lagom-eula">
                <span class="nav__link-text">End-User License Agreement (EULA)</span>
            </a>
        </li>
    </ul>
    <div class="tab-content">
        <div class="tab-pane is-active" id="lagom-license-agreement">
            <div class="widget">
                <div class="widget__top top">
                    <div class="top__title">
                        License Agreement for Lagom WHMCS Products
                    </div>
                </div> 
                <div class="widget__body">
                    <div class="widget__content">
                        {include file="adminarea/includes/license/license-agreement.tpl"}
                    </div>
                </div>
            </div>
        </div>
        <div class="tab-pane" id="lagom-eula">
            <div class="widget">
                <div class="widget__top top">
                    <div class="top__title">
                        End-User License Agreement (EULA) for Lagom WHMCS Products
                    </div>
                </div> 
                <div class="widget__body">
                    <div class="widget__content">
                        {include file="adminarea/includes/license/license-eula.tpl"}
                    </div>
                </div>
            </div>
        </div>
    </div>    
</div>