<?php
$pageTitle = 'Contact - Glitterhaus Cinema';
require __DIR__ . '/partials/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">We're here to help</p>
    <h1>Contact us</h1>
    <p>Have a question about a movie, booking, or your visit? Send us a message.</p>
</section>

<div class="contact-layout">
    <section class="contact-intro" aria-labelledby="contact-intro-title">
        <p class="eyebrow">Get in touch</p>
        <h2 id="contact-intro-title">How can we help?</h2>
        <p>
            Tell us what you need and our team will get back to you within two working days.
        </p>
    </section>

    <section class="contact-form-card" aria-labelledby="contact-form-title">
        <h2 id="contact-form-title">Send us a message</h2>
        <form method="post" action="index.php?page=contactSend">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden"
                   name="contact_form_token"
                   value="<?= htmlspecialchars($_SESSION['contact_form_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="contact-honeypot" aria-hidden="true">
                <label for="contact-website">Leave this field empty</label>
                <input id="contact-website"
                       type="text"
                       name="website"
                       tabindex="-1"
                       autocomplete="off">
            </div>

            <div class="contact-form-fields">
                <div class="contact-field">
                    <label for="first">First name</label>
                    <input id="first"
                           type="text"
                           name="first"
                           autocomplete="given-name"
                           maxlength="80"
                           required>
                </div>

                <div class="contact-field">
                    <label for="last">Last name</label>
                    <input id="last"
                           type="text"
                           name="last"
                           autocomplete="family-name"
                           maxlength="80"
                           required>
                </div>

                <div class="contact-field contact-field--wide">
                    <label for="email">Your email</label>
                    <input id="email"
                           type="email"
                           name="email"
                           autocomplete="email"
                           maxlength="254"
                           placeholder="you@example.com"
                           required>
                </div>

                <div class="contact-field contact-field--wide">
                    <label for="subject">Subject</label>
                    <input id="subject"
                           type="text"
                           name="subject"
                           maxlength="150"
                           placeholder="How can we help?"
                           required>
                </div>

                <div class="contact-field contact-field--wide">
                    <label for="message">Message</label>
                    <textarea id="message"
                              name="message"
                              placeholder="Write your message here..."
                              rows="6"
                              maxlength="5000"
                              required></textarea>
                </div>
            </div>

            <div class="contact-submit-row">
                <p class="form-note">We'll get back to you within two working days.</p>
                <button class="button" name="submit" type="submit" value="1">
                    Send message
                </button>
            </div>
        </form>
    </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
