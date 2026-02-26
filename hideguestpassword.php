<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class HideGuestPassword extends Module
{
    public function __construct()
    {
        $this->name = 'hideguestpassword';
        $this->tab = 'checkout';
        $this->version = '1.0.0';
        $this->author = 'Khouloud Haddad Amamou';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Hide Password in Guest Checkout');
        $this->description = $this->l('Removes password field when guest checkout is enabled.');
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('actionCustomerFormBuilderModifier')
            && $this->registerHook('actionObjectCustomerAddBefore')
            && $this->registerHook('header');
    }

    /**
     * Remove password field from checkout form
     */
    public function hookActionCustomerFormBuilderModifier($params)
    {
        // Only apply on checkout page
        if ($this->context->controller->php_self !== 'order') {
            return;
        }

        // Check if guest checkout is enabled
        if (!Configuration::get('PS_GUEST_CHECKOUT_ENABLED')) {
            return;
        }

        $formBuilder = $params['form_builder'];

        if ($formBuilder->has('password')) {
            $formBuilder->remove('password');
        }
    }

    /**
     * Force customer as guest and auto-generate password
     */
    public function hookActionObjectCustomerAddBefore($params)
    {
        $customer = $params['object'];

        if (!Configuration::get('PS_GUEST_CHECKOUT_ENABLED')) {
            return;
        }

        // Force guest
        $customer->is_guest = 1;

        // Auto-generate password if missing
        if (empty($customer->passwd)) {
            $customer->passwd = Tools::encrypt(
                Tools::passwdGen()
            );
        }
    }

    /**
     * Hide password visually (safety layer)
     */
    public function hookHeader()
    {
        if ($this->context->controller->php_self === 'order'
            && Configuration::get('PS_GUEST_CHECKOUT_ENABLED')) {

            $this->context->controller->registerStylesheet(
                'hideguestpassword',
                'modules/'.$this->name.'/views/css/hide.css'
            );
        }
    }
}