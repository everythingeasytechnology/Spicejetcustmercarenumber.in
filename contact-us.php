<?php
define('ALLOW_DB_FAILURE', true);

// The contact page is public content and should remain available if the optional
// QR-code lookup is temporarily unavailable.
$p = null;
try {
    require __DIR__ . '/config.php';
    if ($conn) {
        $result = $conn->query("SELECT image, mime FROM public_photo WHERE id = 1");
        $p = $result ? $result->fetch_assoc() : null;
    }
} catch (Throwable $exception) {
    error_log('Contact QR unavailable: ' . get_class($exception) . ' (code ' . $exception->getCode() . ')');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SpiceJet Customer Care Number &amp; Customer Service Number</title>
  <meta name="description" content="Find the SpiceJet customer care number and SpiceJet customer service number for reservations, baggage, refunds and passenger support enquiries.">
  <meta name="robots" content="index, follow, max-image-preview:large">
  <link rel="canonical" href="https://spicejets.in/contact-us.html">
  <meta property="og:type" content="website">
  <meta property="og:title" content="SpiceJet Customer Care Number &amp; Customer Service Number">
  <meta property="og:description" content="Get customer assistance information for reservations, baggage, refunds and passenger relations.">
  <meta property="og:url" content="https://spicejets.in/contact-us.html">
  <meta property="og:image" content="https://spicejets.in/assets/brand-logo.png">
  <script type="application/ld+json">
  {"@context":"https://schema.org","@type":"ContactPage","name":"SpiceJet Customer Care Number and Customer Service Number","url":"https://spicejets.in/contact-us.html","description":"Customer assistance information for reservations, baggage, refunds and passenger enquiries.","inLanguage":"en-IN","isPartOf":{"@type":"WebSite","name":"SpiceJet Customer Support Information","url":"https://spicejets.in/"}}
  </script>
  <link rel="stylesheet" href="./assets/css2">
  <link rel="stylesheet" href="./assets/styles.css">
  <link rel="stylesheet" href="./assets/contact-us.css">
</head>
<body>
  <div data-shared-header></div>

  <main class="contact-main">
    <section class="contact-hero">
      <h1>SpiceJet Customer Care Number &amp; Customer Service</h1>
      <p>Customer assistance information for reservations, baggage, refunds, airport operations and passenger enquiries</p>
    </section>

    <section class="contact-content">
      <div class="support-grid">
        <article class="support-card"><span class="support-icon">☎</span><h2>SpiceJet Customer Care Number</h2><p>Reservation assistance, flight status, baggage enquiries and web check-in support.</p><a href="tel:+917044927792" data-setting="phone">+91 70444 87792</a></article>
        <article class="support-card"><span class="support-icon">✈</span><h2>SpiceJet Customer Service Number</h2><p>Passenger support for booking information, airport assistance and travel-related questions.</p><a href="tel:+917044927792" data-setting="phone">+91 70444 87792</a></article>
        <article class="support-card"><span class="support-icon">✉</span><h2>Passenger Relations</h2><p>Send official complaints, feedback, refund tracking or corporate travel queries.</p><a href="mailto:support@spicejets.in" data-setting="email">support@spicejets.in</a></article>
        <article class="support-card"><span class="support-icon">▣</span><h2>Careers &amp; Placements</h2><p>Document submission, candidate call letters, verification &amp; induction reporting.</p><a href="mailto:support@spicejets.in" data-setting="email">support@spicejets.in</a></article>
      </div>

      <section class="seo-support-copy" aria-labelledby="support-info-title">
        <h2 id="support-info-title">SpiceJet Customer Care and Customer Service Information</h2>
        <p>Use the <strong>SpiceJet customer care number</strong> listed on this page for help with flight reservations, booking information, baggage queries and airport assistance. The <strong>SpiceJet customer service number</strong> can also be used for general passenger-support enquiries. Keep your booking reference or PNR ready so the support team can understand your request quickly.</p>
      </section>

      <div class="contact-layout">
        <!-- <section class="enquiry-panel">
          <h2>Submit an Enquiry / Message</h2><p>Fill out the form below and our customer experience or recruitment team will get back to you within 24 hours.</p>
          <form id="contactForm">
            <div class="form-grid"><label>Your Full Name *<input name="name" required placeholder="Enter your full name"></label><label>Email Address *<input type="email" name="email" required placeholder="yourname.com"></label><label>Contact / Mobile Number *<input type="tel" name="phone" required pattern="[0-9 +()-]{10,}" placeholder="10-digit mobile number"></label><label>Category of Inquiry *<select name="category" required><option value="">Select a category</option><option>Aviation Career &amp; Induction Training</option><option>Flight Reservation &amp; Baggage</option><option>Refund &amp; Passenger Relations</option><option>Corporate Travel</option></select></label></div>
            <label>Candidate Reference ID or PNR (Optional)<input name="reference" placeholder="e.g. SJ-2026-XXXX or 6-character PNR"></label>
            <label>Your Message / Query Details *<textarea name="message" required placeholder="Please describe your enquiry in detail..."></textarea></label>
            <button type="submit">🚀 Send Message Now</button><p class="form-status" id="formStatus" role="status"></p>
          </form>
        </section> -->
        <section class="candidate-notice" aria-labelledby="candidate-notice-title">
          <div>
            <h2 id="candidate-notice-title">Candidate Verification Notice</h2>
            <a class="candidate-notice-careers" href="#">SpiceJet Careers <span aria-hidden="true">↗</span></a>
            <p class="candidate-notice-fee">Recruitment fee <strong>₹1250</strong></p>
            <p class="candidate-notice-details">
              <!-- <span class="candidate-notice-icon" aria-hidden="true">i</span> -->
              <!-- <span>If someone requests payment for a SpiceJet job or interview, read the <a href="https://corporate.spicejet.com/JobFraudAlert.aspx">recruitment fraud alert</a>.</span> -->
            </p>
          </div>
          <figure class="candidate-notice-qr">
            
            
       <?php if ($p && !empty($p['image']) && !empty($p['mime'])): ?>
         <img src="data:<?= htmlspecialchars($p['mime']) ?>;base64,<?= base64_encode($p['image']) ?>" width="328" height="328" alt="QR Code">
       <?php else: ?>
         <div class="qr-unavailable" role="status">QR code temporarily unavailable.</div>
       <?php endif; ?>
            <figcaption>Scan for SpiceJet Careers</figcaption>
          </figure>
        </section>
        <aside class="contact-sidebar">
          <section class="info-panel"><h2>🏢 Registered Corporate Office</h2><div class="info-row"><b>📍 Headquarters &amp; Corporate Office:</b><p data-setting="address">Level 1, Tower C, Global Business Park Mehrauli - Gurgaon Road, Gurugram, Haryana</p></div><div class="info-row"><b>⏰ Operating Hours:</b><p>24/7 Passenger Support | Mon - Sat 09:00 AM - 06:30 PM (Aviation HR Desk)</p></div><div class="info-row"><b>🚨 Emergency Assistance:</b><p data-setting="phone">+91 70444 87792</p></div></section>
          <section class="info-panel"><h2>✈ Primary Airport Stations &amp; Induction Hubs</h2><p>SpiceJet operates flight departures and regional crew training facilities at the following major hubs:</p><div class="airport-grid"><div><b>DEL – New Delhi</b><span>Terminal 3, IGI Airport</span></div><div><b>BOM – Mumbai</b><span>Terminal 2, CSMIA Airport</span></div><div><b>CCU – Kolkata</b><span>NSCB International Airport</span></div><div><b>BLR – Bengaluru</b><span>Kempegowda Intl Airport</span></div><div><b>HYD – Hyderabad</b><span>Rajiv Gandhi Intl Airport</span></div><div><b>MAA – Chennai</b><span>Chennai Domestic Terminal</span></div></div></section>
        </aside>
      </div>
    </section>
  </main>
  <div data-shared-footer></div>
  <script src="./includes/components.js"></script>
  <script src="./assets/contact-us.js"></script>
</body>
</html>
