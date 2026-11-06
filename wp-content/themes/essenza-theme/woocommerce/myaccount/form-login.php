<?php
/**
 * Essenza Furniture - Luxury Unified Authentication Screen (Sign In & Create Account Tabs)
 *
 * @package Essenza_Theme
 * @see     https://woocommerce.com/document/template-structure/
 * @version 9.9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

do_action( 'woocommerce_before_customer_login_form' ); ?>

<div class="essenza-auth-container" id="customer_login">
    <div class="essenza-auth-card">
        
        <!-- Tab Controls -->
        <div class="essenza-auth-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Authentication Options', 'essenza-theme' ); ?>">
            <button type="button" class="auth-tab-btn active" data-tab="login" role="tab" aria-selected="true" aria-controls="pane-login" id="tab-login">
                <?php esc_html_e( 'Sign In', 'essenza-theme' ); ?>
            </button>
            <button type="button" class="auth-tab-btn" data-tab="register" role="tab" aria-selected="false" aria-controls="pane-register" id="tab-register">
                <?php esc_html_e( 'Create Account', 'essenza-theme' ); ?>
            </button>
        </div>

        <!-- Login Form Pane -->
        <div class="essenza-auth-pane active" id="pane-login" role="tabpanel" aria-labelledby="tab-login">
            <form class="woocommerce-form woocommerce-form-login login" method="post" novalidate>
                <?php do_action( 'woocommerce_login_form_start' ); ?>

                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                    <label for="username"><?php esc_html_e( 'Username or email address', 'essenza-theme' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
                    <input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) && is_string( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" required aria-required="true" />
                </p>

                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                    <label for="password"><?php esc_html_e( 'Password', 'essenza-theme' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
                    <input class="woocommerce-Input woocommerce-Input--text input-text" type="password" name="password" id="password" autocomplete="current-password" required aria-required="true" />
                </p>

                <?php do_action( 'woocommerce_login_form' ); ?>

                <p class="form-row rememberme-row">
                    <label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme">
                        <input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" /> <span><?php esc_html_e( 'Remember me', 'essenza-theme' ); ?></span>
                    </label>
                </p>

                <p class="form-row submit-row">
                    <?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
                    <button type="submit" class="woocommerce-button button woocommerce-form-login__submit" name="login" value="<?php esc_attr_e( 'Log in', 'essenza-theme' ); ?>">
                        <?php esc_html_e( 'Sign In', 'essenza-theme' ); ?>
                    </button>
                </p>

                <p class="woocommerce-LostPassword lost_password">
                    <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Lost your password?', 'essenza-theme' ); ?></a>
                </p>

                <?php do_action( 'woocommerce_login_form_end' ); ?>
            </form>
        </div>

        <!-- Register Form Pane -->
        <div class="essenza-auth-pane" id="pane-register" role="tabpanel" aria-labelledby="tab-register">
            <form method="post" class="woocommerce-form woocommerce-form-register register" <?php do_action( 'woocommerce_register_form_tag' ); ?> >
                <?php do_action( 'woocommerce_register_form_start' ); ?>

                <?php if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) : ?>
                    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                        <label for="reg_username"><?php esc_html_e( 'Username', 'essenza-theme' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
                        <input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="reg_username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" required aria-required="true" />
                    </p>
                <?php endif; ?>

                <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                    <label for="reg_email"><?php esc_html_e( 'Email address', 'essenza-theme' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
                    <input type="email" class="woocommerce-Input woocommerce-Input--text input-text" name="email" id="reg_email" autocomplete="email" value="<?php echo ( ! empty( $_POST['email'] ) ) ? esc_attr( wp_unslash( $_POST['email'] ) ) : ''; ?>" required aria-required="true" />
                </p>

                <?php if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>
                    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                        <label for="reg_password"><?php esc_html_e( 'Password', 'essenza-theme' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
                        <input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password" id="reg_password" autocomplete="new-password" required aria-required="true" />
                    </p>
                <?php else : ?>
                    <p class="woocommerce-form-row form-row form-row-wide reg-notice">
                        <?php esc_html_e( 'A link to set a new password will be sent to your email address.', 'essenza-theme' ); ?>
                    </p>
                <?php endif; ?>

                <?php do_action( 'woocommerce_register_form' ); ?>

                <p class="woocommerce-form-row form-row submit-row">
                    <?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
                    <button type="submit" class="woocommerce-Button woocommerce-button button woocommerce-form-register__submit" name="register" value="<?php esc_attr_e( 'Register', 'essenza-theme' ); ?>">
                        <?php esc_html_e( 'Create Account', 'essenza-theme' ); ?>
                    </button>
                </p>

                <?php do_action( 'woocommerce_register_form_end' ); ?>
            </form>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const tabs = document.querySelectorAll('.auth-tab-btn');
  const panes = document.querySelectorAll('.essenza-auth-pane');

  tabs.forEach(tab => {
    tab.addEventListener('click', function () {
      tabs.forEach(t => {
        t.classList.remove('active');
        t.setAttribute('aria-selected', 'false');
      });
      panes.forEach(p => p.classList.remove('active'));

      this.classList.add('active');
      this.setAttribute('aria-selected', 'true');
      const targetPane = document.getElementById('pane-' + this.dataset.tab);
      if (targetPane) {
        targetPane.classList.add('active');
      }
    });
  });

  if (window.location.hash === '#register') {
    const regTab = document.querySelector('.auth-tab-btn[data-tab="register"]');
    if (regTab) regTab.click();
  }
});
</script>

<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
