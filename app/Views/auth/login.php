    <section class="page" id="login-page" data-view="login">
      <div class="login-wrap">
        <div class="login-intro"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 64 64" focusable="false">
              <path
                d="M31 53V16m0 13c-8 0-13-5-14-12 8 0 13 4 14 12Zm0 8c8 0 13-5 14-12-8 0-13 4-14 12Zm0-20c-6-1-9-5-9-11 6 1 9 5 9 11Zm0-5c6-2 9-6 8-12-6 2-9 6-8 12ZM21 54h22" />
            </svg></span><span class="eyebrow">Integrain Portal</span>
          <h1>Welcome back</h1>
          <p>Sign in to your account. Integrain will open the dashboard assigned to your account.</p>
          <div class="login-help">Use the username or employee email assigned to you by the store administrator.</div>
        </div>
        <form class="login-form" id="login-form"><span class="eyebrow">Secure sign in</span>
          <h2>Sign in to your account</h2>
          <p>Your account determines which dashboard you can access.</p><label>Username or email<input type="text"
              id="login-email" required placeholder="Username or name@example.com" autocomplete="username"></label><label>Password
            <div class="password-field"><input type="password" id="login-password" required
                placeholder="Enter your password" autocomplete="current-password"><button type="button"
                id="toggle-password" aria-label="Show password" title="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button></div>
          </label><button class="button full" type="submit">Sign in <span>&#8594;</span></button>
          <button class="back-home" type="button" id="forgot-password-link">Forgot password?</button>
          <p class="login-error" id="login-error" role="alert"></p><button class="back-home" type="button"
            data-page="home">&#8592; Back to home</button>
        </form>
        <form class="login-form" id="forgot-password-form" hidden><span class="eyebrow">Account recovery</span>
          <h2>Forgot your password?</h2><p>Enter your username or employee email. If it matches an active account, we’ll send a reset code.</p>
          <label>Username or email<input type="text" id="reset-identity" required maxlength="100" autocomplete="username" placeholder="Username or name@example.com"></label>
          <button class="button full" type="submit">Send reset code <span>&#8594;</span></button>
          <p class="login-error" id="forgot-password-message" role="status"></p>
          <button class="back-home" type="button" id="back-to-login">&#8592; Back to sign in</button>
        </form>
        <form class="login-form" id="reset-password-form" hidden><span class="eyebrow">Secure account recovery</span>
          <h2>Enter your code</h2><p>Enter the six-digit code sent to your employee email, then choose a new password.</p>
          <label>Six-digit code<input type="text" id="reset-otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" placeholder="000000"></label>
          <label>New password<input type="password" id="reset-new-password" minlength="8" maxlength="72" required autocomplete="new-password" placeholder="At least 8 characters"></label>
          <button class="button full" type="submit">Reset password <span>&#8594;</span></button>
          <p class="login-error" id="reset-password-message" role="alert"></p>
          <button class="back-home" type="button" id="resend-reset-code">Resend code</button>
          <button class="back-home" type="button" id="reset-back-to-login">&#8592; Back to sign in</button>
        </form>
      </div>
    </section>

    <div class="modal fade" id="loginErrorModal" tabindex="-1" aria-labelledby="loginErrorTitle" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content login-error-modal">
          <div class="modal-header">
            <h2 class="modal-title fs-5" id="loginErrorTitle"><i class="bi bi-exclamation-circle-fill me-2" aria-hidden="true"></i>Unable to sign in</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p id="login-error-message" class="mb-3" role="alert">The username/email or password is incorrect.</p>
          </div>
          <div class="modal-footer"><button type="button" class="button" data-bs-dismiss="modal" id="login-error-retry">Try again</button></div>
        </div>
      </div>
    </div>
