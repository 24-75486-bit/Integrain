    <section class="page active" id="home-page" data-view="home">
      <section class="hero">
        <div class="hero-copy">
          <span class="eyebrow">Good food starts with good rice</span>
          <h1>Jun &amp; Bebot's<br><em>Bigasan</em></h1>
          <p>Quality rice. Affordable prices.<br>For every Filipino family.</p>
          <a class="button button-light" href="#products" data-page="products">Explore our rice <span>&#8594;</span></a>
        </div>
        <div class="hero-image" role="img" aria-label="Rice sacks and golden rice fields"></div>

      </section>
      <section class="benefits" aria-label="Why shop with us">
        <article class="benefit"><span class="benefit-icon">&#10047;</span>
          <h3>Quality products</h3>
          <p>Fresh, carefully selected rice varieties.</p>
        </article>
        <article class="benefit"><span class="benefit-icon">&#10022;</span>
          <h3>Affordable prices</h3>
          <p>Best value for your family budget.</p>
        </article>
        <article class="benefit"><span class="benefit-icon">&#9829;</span>
          <h3>Trusted community</h3>
          <p>Serving our neighbors with care.</p>
        </article>
      </section>
      <section class="section-head" id="products">
        <div><span class="eyebrow">From our store to your table</span>
          <h2>Our Products</h2>
        </div><button class="text-button" data-page="products">View all products &#8594;</button>
      </section>
      <div class="product-grid" id="home-products"></div>
      <section class="join-banner">
        <div><span class="eyebrow">Grow with our team</span>
          <h2>Be part of our family.</h2>
          <p>We're always happy to meet hardworking people from our community.</p>
        </div><button class="button" data-apply-start>Apply for a job <span>&#8594;</span></button>
      </section>
      <section class="store-location" aria-labelledby="store-location-title">
        <div class="section-head">
          <div><span class="eyebrow">Visit us</span>
            <h2 id="store-location-title">Find our store</h2>
          </div>
        </div>
        <div class="story-map rounded-5 shadow">
          <iframe src="https://www.openstreetmap.org/export/embed.html?bbox=120.6449%2C14.0334%2C120.6560%2C14.0445&amp;layer=mapnik&amp;marker=14.038972%2C120.650472"
            title="Jun &amp; Bebot's Bigasan location map" loading="lazy"
            referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
        </div>
      </section>
      <section class="home-application" id="apply" aria-labelledby="home-application-title">
        <div class="home-application-heading">
          <span class="eyebrow">Grow with our team</span>
          <h2 id="home-application-title">Apply to join us</h2>
          <p>Complete the form below and our team will review your application.</p>
        </div>
        <form id="home-application-form" class="home-application-form">
          <label class="application-field application-field-wide">Full Name
            <input name="full_name" type="text" required maxlength="120" pattern=".*\s+.*" autocomplete="name" placeholder="Juan Dela Cruz" title="Enter your first and last name.">
          </label>
          <label class="application-field">Email Address
            <input name="email" type="email" required maxlength="100" autocomplete="email" placeholder="example@gmail.com">
          </label>
          <label class="application-field">Phone Number
            <input name="phone" type="tel" required maxlength="20" autocomplete="tel" pattern="[0-9+(). -]{7,20}" placeholder="e.g. 0912-345-6789">
          </label>
          <label class="application-field">Position
            <select name="opening_id" required>
              <option value="">Select an available position</option>
              <?php foreach (($openPositions ?? []) as $opening): ?>
                <option value="<?= (int) $opening['opening_id'] ?>"><?= esc($opening['description']) ?></option>
              <?php endforeach ?>
              <?php if (empty($openPositions)): ?>
                <option value="" disabled>No positions are currently available</option>
              <?php endif ?>
            </select>
          </label>
          <label class="application-field">Birthday
            <input name="birth_date" type="date" required max="<?= esc(date('Y-m-d')) ?>" autocomplete="bday">
          </label>
          <label class="application-field">Age
            <input name="age" type="number" readonly required placeholder="Auto-calculated from birthday" aria-describedby="application-age-help">
            <small id="application-age-help">Calculated automatically from your birthday.</small>
          </label>
          <div class="application-field application-field-wide home-application-actions">
            <button class="button" type="submit">Submit Application <span>&#8594;</span></button>
            <p id="home-application-message" role="status" aria-live="polite"></p>
          </div>
        </form>
      </section>
    </section>
