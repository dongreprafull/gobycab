-- Facebook Login's "User Data Deletion" app setting requires a public URL
-- telling users how to request their account/data be deleted. Adds that
-- page to content_pages (served at /public/page.php?slug=data-deletion)
-- with real instructions, so it works the same on a fresh install as it
-- was set up directly on the live gobycab.in database.
INSERT INTO content_pages (slug, title, body) VALUES (
    'data-deletion',
    'Data Deletion Instructions',
    '<p>If you would like GoByCab to delete your account and personal data, send a request by email to <a href="mailto:admin@gobycab.in">admin@gobycab.in</a> from the email address or mobile number you registered with.</p>
<p>Please include in your email:</p>
<ul>
<li>Your registered name</li>
<li>Your registered mobile number and/or email address</li>
<li>If you signed up using Facebook or Google Login, please mention that</li>
</ul>
<p>Once we verify the request, we will delete your profile information (name, contact details, photo, saved vehicles) from our systems within 7 working days.</p>
<p>Please note: ride, booking and payment records that we are required to keep for safety, fraud-prevention or legal/tax reasons may be retained in an anonymized form even after your account is deleted, as permitted by applicable law.</p>'
) ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body);
