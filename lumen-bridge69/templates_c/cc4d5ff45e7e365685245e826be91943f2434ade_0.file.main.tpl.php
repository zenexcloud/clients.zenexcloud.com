<?php
/* Smarty version 3.1.48, created on 2026-11-14 14:27:05
  from '/home/zenexcloud/public_html/clients.zenexcloud.com/modules/servers/puqMinIOS3/lib/templates/main.tpl' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_6af86fb9102b82_12672094',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'cc4d5ff45e7e365685245e826be91943f2434ade' => 
    array (
      0 => '/home/zenexcloud/public_html/clients.zenexcloud.com/modules/servers/puqMinIOS3/lib/templates/main.tpl',
      1 => 1778299842,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_6af86fb9102b82_12672094 (Smarty_Internal_Template $_smarty_tpl) {
?><div class="row">

    <div class="col-xs-12 col-sm-6">
        <div class="panel panel-info">
            <div class="panel-heading"><span class="glyphicon glyphicon-hdd"></span> Disk Settings</div>
            <div class="panel-body">
                <div class="form-group">
                    <label>Disk space size</label>
                    <input type="number"
                           name="packageconfigoption[24][disk_space_size]"
                           class="form-control"
                           value="<?php echo (($tmp = @$_smarty_tpl->tpl_vars['package_options']->value['disk_space_size'])===null||$tmp==='' ? '' : $tmp);?>
"
                           min="0">
                    <span class="help-block">Allocated disk space for MinIO in selected unit</span>
                </div>
                <div class="form-group">
                    <label>Unit</label>
                    <select name="packageconfigoption[24][unit]" class="form-control">
                        <option value="MB" <?php if ($_smarty_tpl->tpl_vars['package_options']->value['unit'] == 'MB') {?>selected<?php }?>>MegaByte</option>
                        <option value="GB" <?php if ($_smarty_tpl->tpl_vars['package_options']->value['unit'] == 'GB') {?>selected<?php }?>>GigaByte</option>
                        <option value="TB" <?php if ($_smarty_tpl->tpl_vars['package_options']->value['unit'] == 'TB') {?>selected<?php }?>>TeraByte</option>
                        <option value="PB" <?php if ($_smarty_tpl->tpl_vars['package_options']->value['unit'] == 'PB') {?>selected<?php }?>>PetaByte</option>
                    </select>
                    <span class="help-block">Unit of measure for disk space</span>
                </div>
            </div>
        </div>

        <div class="panel panel-info">
            <div class="panel-heading"><span class="glyphicon glyphicon-alert"></span> Disk Notifications</div>
            <div class="panel-body">
                <div class="form-group">
                    <label>Notification at %</label>
                    <input type="number"
                           name="packageconfigoption[24][notification_disk_limit_percentage]"
                           class="form-control"
                           value="<?php echo (($tmp = @$_smarty_tpl->tpl_vars['package_options']->value['notification_disk_limit_percentage'])===null||$tmp==='' ? '' : $tmp);?>
"
                           min="1" max="100">
                    <span class="help-block">Threshold to notify the user about low disk space</span>
                </div>
                <div class="form-group">
                    <label>Notification email template</label>
                    <select name="packageconfigoption[24][notification_disk_limit_email]" class="form-control">
                        <option value="">None</option>
                        <?php
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['email_templates']->value, 'tpl');
$_smarty_tpl->tpl_vars['tpl']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['tpl']->value) {
$_smarty_tpl->tpl_vars['tpl']->do_else = false;
?>
                            <option value="<?php echo $_smarty_tpl->tpl_vars['tpl']->value;?>
"
                                    <?php if ($_smarty_tpl->tpl_vars['tpl']->value == $_smarty_tpl->tpl_vars['package_options']->value['notification_disk_limit_email']) {?>selected<?php }?>><?php echo $_smarty_tpl->tpl_vars['tpl']->value;?>
</option>
                        <?php
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);?>
                    </select>
                    <span class="help-block">Email template for disk limit notifications</span>
                </div>
                <div class="form-group">
                    <label>Suspension email template</label>
                    <select name="packageconfigoption[24][suspend_exceeding_template]" class="form-control">
                        <option value="">None</option>
                        <?php
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['email_templates']->value, 'tpl');
$_smarty_tpl->tpl_vars['tpl']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['tpl']->value) {
$_smarty_tpl->tpl_vars['tpl']->do_else = false;
?>
                            <option value="<?php echo $_smarty_tpl->tpl_vars['tpl']->value;?>
"
                                    <?php if ($_smarty_tpl->tpl_vars['tpl']->value == $_smarty_tpl->tpl_vars['package_options']->value['suspend_exceeding_template']) {?>selected<?php }?>><?php echo $_smarty_tpl->tpl_vars['tpl']->value;?>
</option>
                        <?php
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);?>
                    </select>
                    <span class="help-block">Email template when disk limit is exceeded</span>
                </div>
            </div>
        </div>

        <div class="panel panel-info">
            <div class="panel-heading"><span class="glyphicon glyphicon-folder-open"></span> Default Bucket</div>
            <div class="panel-body">
                <div class="form-group">
                    <label>Create default bucket</label>
                    <select name="packageconfigoption[24][create_default_bucket]" class="form-control">
                        <option value="yes"
                                <?php if ($_smarty_tpl->tpl_vars['package_options']->value['create_default_bucket'] == 'yes') {?>selected<?php }?>>Yes
                        </option>
                        <option value="no"
                                <?php if ($_smarty_tpl->tpl_vars['package_options']->value['create_default_bucket'] == 'no') {?>selected<?php }?>>No
                        </option>
                    </select>
                    <span class="help-block">Once the user is created, a default bucket will be created</span>
                </div>
                <div class="form-group">
                    <label>Default bucket postfix</label>
                    <input type="text"
                           name="packageconfigoption[24][default_bucket_postfix]"
                           class="form-control"
                           value="<?php echo (($tmp = @$_smarty_tpl->tpl_vars['package_options']->value['default_bucket_postfix'])===null||$tmp==='' ? '' : $tmp);?>
">
                    <span class="help-block">Will be appended to the end of bucket name.<br>Only small letters and numbers and symbol "-"</span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6">
        <div class="panel panel-info">
            <div class="panel-heading"><span class="glyphicon glyphicon-user"></span> User</div>
            <div class="panel-body">
                <div class="form-group">
                    <label>Username rule</label>
                    <input type="text"
                           name="packageconfigoption[24][username_rule]"
                           class="form-control"
                           value="<?php echo (($tmp = @$_smarty_tpl->tpl_vars['package_options']->value['username_rule'])===null||$tmp==='' ? '' : $tmp);?>
">
                    <span class="help-block">
                        Username template using macros.<br><br>

                        <strong>Base macros:</strong><br>
                        <code>{client_id}</code> – Client ID<br>
                        <code>{service_id}</code> – Service ID<br><br>

                        <strong>Random macros:</strong><br>
                        <code>{random_digit_x}</code> – Random digits, where <code>x</code> is length <br>(example: <code>{random_digit_4}</code>)<br>
                        <code>{random_letter_x}</code> – Random letters (A–Z, a–z), where <code>x</code> is length <br>(example: <code>{random_letter_6}</code>)<br><br>

                        <strong>Date & time macros:</strong><br>
                        <code>{unixtime}</code>,
                        <code>{year}</code>,
                        <code>{month}</code>,
                        <code>{day}</code>,
                        <code>{hour}</code>,
                        <code>{minute}</code>,
                        <code>{second}</code><br><br>

                        <strong>Example:</strong><br>
                        <code>{client_id}-{service_id}-{random_digit_4}</code>
                    </span>
                </div>

                <div class="form-group">
                    <label>Password rule</label>
                    <input type="text"
                           name="packageconfigoption[24][password_rule]"
                           class="form-control"
                           value="<?php echo (($tmp = @$_smarty_tpl->tpl_vars['package_options']->value['password_rule'])===null||$tmp==='' ? '' : $tmp);?>
">
                    <span class="help-block">
                        Password generation rule in format <code>length:charset</code>.<br>
                        Example:<br>
                        <code>12:1234567890</code><br>
                        This will generate a 12-character password using the provided characters.
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xs-12 col-sm-6">
        <div class="panel panel-info">
            <div class="panel-heading"><span class="glyphicon glyphicon-time"></span> History & Group</div>
            <div class="panel-body">
                <div class="form-group">
                    <label>Save history (days)</label>
                    <input type="number"
                           name="packageconfigoption[24][save_usage_history]"
                           class="form-control"
                           value="<?php echo (($tmp = @$_smarty_tpl->tpl_vars['package_options']->value['save_usage_history'])===null||$tmp==='' ? '' : $tmp);?>
">
                    <span class="help-block">Number of days to keep usage statistics in WHMCS</span>
                </div>
                <div class="form-group">
                    <label>Group</label>
                    <input type="text"
                           name="packageconfigoption[24][group]"
                           class="form-control"
                           value="<?php echo (($tmp = @$_smarty_tpl->tpl_vars['package_options']->value['group'])===null||$tmp==='' ? '' : $tmp);?>
">
                    <span class="help-block">Group assigned to the user in MinIO</span>
                </div>
            </div>
        </div>

        <div class="panel panel-info">
            <div class="panel-heading"><span class="glyphicon glyphicon-dashboard"></span> Client Area</div>
            <div class="panel-body">
                <div class="form-group">
                    <label>Link to instruction</label>
                    <input type="text"
                           name="packageconfigoption[24][link_to_instruction]"
                           class="form-control"
                           value="<?php echo (($tmp = @$_smarty_tpl->tpl_vars['package_options']->value['link_to_instruction'])===null||$tmp==='' ? '' : $tmp);?>
">
                    <span class="help-block">A link to the instruction will be reflected in the client area.</span>
                </div>
                <div class="form-group">
                    <label>Show password</label>
                    <select name="packageconfigoption[24][show_password]" class="form-control">
                        <option value="show_button" <?php if ($_smarty_tpl->tpl_vars['package_options']->value['show_password'] == 'show_button') {?>selected<?php }?>>
                            Show button
                        </option>
                        <option value="plain_text" <?php if ($_smarty_tpl->tpl_vars['package_options']->value['show_password'] == 'plain_text') {?>selected<?php }?>>
                            Plain text
                        </option>
                        <option value="no" <?php if ($_smarty_tpl->tpl_vars['package_options']->value['show_password'] == 'no') {?>selected<?php }?>>No</option>
                    </select>
                    <span class="help-block">Defines how the password is displayed in the client area</span>
                </div>
            </div>
        </div>

    </div>

    <div class="col-xs-12">
        <div class="panel panel-info">
            <div class="panel-heading"><span class="glyphicon glyphicon-file"></span> IAM Policies</div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Raw Policy</label>
                            <textarea class="form-control"
                                      name="packageconfigoption[24][raw_policy]"
                                      rows="15"><?php echo (($tmp = @$_smarty_tpl->tpl_vars['package_options']->value['raw_policy'])===null||$tmp==='' ? '' : $tmp);?>
</textarea>
                            <span class="help-block">&lt;USER_ID&gt; - Macro to be replaced with actual user ID</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-group">
                            <label>Raw Policy (Disk Limit)</label>
                            <textarea class="form-control"
                                      name="packageconfigoption[24][raw_policy_disk_limit]"
                                      rows="15"><?php echo (($tmp = @$_smarty_tpl->tpl_vars['package_options']->value['raw_policy_disk_limit'])===null||$tmp==='' ? '' : $tmp);?>
</textarea>
                            <span class="help-block">Policy applied when disk limit is reached.<br>&lt;USER_ID&gt; - Macro to be replaced with actual user ID</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div><?php }
}
