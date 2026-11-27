/*
 * Welcome to your app's main JavaScript file!
 *
 * We recommend including the built version of this JavaScript file
 * (and its CSS file) in your base layout (base.html.twig).
 */

// any CSS you import will output into a single css file (app.css in this case)
import './styles/app.scss';

const $ = require('jquery');
global.$ = global.jQuery = $;
// this "modifies" the jquery module: adding behavior to it
// the bootstrap module doesn't export/return anything
import * as bootstrap from 'bootstrap';
global.bootstrap = bootstrap;
require('tablesorter');
require('@fortawesome/fontawesome-free/js/all.js');
import 'select2';
import capPassReset from './js/captcha_submit_pass_reset';
import capRegister from './js/captcha_submit_register';
global.captchaPassResetFormSubmit = capPassReset;
global.captchaRegisterFormSubmit = capRegister;

var posthubLetterForms = [];
var posthubLetterFormsToSubmit = [];
var posthubFormNumber = 0;

global.posthubLetterForms = posthubLetterForms;
global.posthubLetterFormsToSubmit = posthubLetterFormsToSubmit;
global.posthubFormNumber = posthubFormNumber;

import rebind from './js/rebind';

$(document).on('submit', 'form.deleteForm', function (event) {
    if (!window.confirm('Are you sure you want to delete this item?')) {
        event.preventDefault();
    }
});

$(document).ready(function () {
    rebind();
});


// start the Stimulus application
import './bootstrap';

