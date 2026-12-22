<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/Helpers.php';

Auth::requireUser();

$pdo = Database::pdo();
$neighborhoods = array_keys(kano_neighborhoods());
$propertyTypes = property_types_list();
$conditions = building_conditions_list();

$filters = [
    'q'             => trim((string)($_GET['q'] ?? '')),
    'neighborhood'  => trim((string)($_GET['neighborhood'] ?? '')),
    'property_type' => trim((string)($_GET['property_type'] ?? '')),
    'bedrooms'      => trim((string)($_GET['bedrooms'] ?? '')),
    'condition'     => trim((string)($_GET['condition'] ?? '')),
    'max_rent'      => trim((string)($_GET['max_rent'] ?? '')),
    'sort'          => trim((string)($_GET['sort'] ?? 'featured')),
];

$pageTitle = 'Browse Verified Properties — GidaOnline KSHRA';
$activeNav = 'properties';
require __DIR__ . '/includes/header.php';
?>

<section class="section-sm section-navy">
  <div class="container">
    <span class="hero-kicker">Kano State Verified Housing Directory</span>
    <h1>Discover State-Verified Rental Properties</h1>
    <p style="color:#D7E1EC;max-width:720px;margin-bottom:0;">
      Filter vetted properties by neighborhood, apartment type, minimum bedrooms, building condition, and annual rent. Every listing is linked to a KSHRA-verified landlord.
    </p>
  </div>
</section>

<section class="section-sm">
  <div class="container">
    <div class="panel" style="margin-bottom:24px;">
      <form id="discovery-filter-form" class="form-grid" aria-label="Filter rental properties">
        <div class="form-group">
          <label for="f-q">Keyword or Registry ID</label>
          <input type="text" id="f-q" name="q" class="form-control" value="<?= e($filters['q']) ?>" placeholder="e.g. Borehole, KSHRA-PROP-101">
        </div>
        <div class="form-group">
          <label for="f-neighborhood">Neighborhood / Area</label>
          <select id="f-neighborhood" name="neighborhood" class="form-control">
            <option value="">All Neighborhoods</option>
            <?php foreach ($neighborhoods as $area): ?>
              <option value="<?= e($area) ?>" <?= $filters['neighborhood'] === $area ? 'selected' : '' ?>><?= e($area) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="f-type">Property Type</label>
          <select id="f-type" name="property_type" class="form-control">
            <option value="">All Property Types</option>
            <?php foreach ($propertyTypes as $type): ?>
              <option value="<?= e($type) ?>" <?= $filters['property_type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="f-bedrooms">Min. Bedrooms</label>
          <select id="f-bedrooms" name="bedrooms" class="form-control">
            <option value="">Any Bedrooms</option>
            <option value="1" <?= $filters['bedrooms'] === '1' ? 'selected' : '' ?>>1+ Bedroom</option>
            <option value="2" <?= $filters['bedrooms'] === '2' ? 'selected' : '' ?>>2+ Bedrooms</option>
            <option value="3" <?= $filters['bedrooms'] === '3' ? 'selected' : '' ?>>3+ Bedrooms</option>
            <option value="4" <?= $filters['bedrooms'] === '4' ? 'selected' : '' ?>>4+ Bedrooms</option>
          </select>
        </div>
        <div class="form-group">
          <label for="f-condition">Building Condition</label>
          <select id="f-condition" name="condition" class="form-control">
            <option value="">Any Condition</option>
            <?php foreach ($conditions as $cond): ?>
              <option value="<?= e($cond) ?>" <?= $filters['condition'] === $cond ? 'selected' : '' ?>><?= e($cond) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="f-max-rent">Max Annual Rent (₦)</label>
          <select id="f-max-rent" name="max_rent" class="form-control">
            <option value="">No Maximum Limit</option>
            <option value="250000" <?= $filters['max_rent'] === '250000' ? 'selected' : '' ?>>Up to ₦250,000 / yr</option>
            <option value="500000" <?= $filters['max_rent'] === '500000' ? 'selected' : '' ?>>Up to ₦500,000 / yr</option>
            <option value="900000" <?= $filters['max_rent'] === '900000' ? 'selected' : '' ?>>Up to ₦900,000 / yr</option>
            <option value="2000000" <?= $filters['max_rent'] === '2000000' ? 'selected' : '' ?>>Up to ₦2,000,000 / yr</option>
          </select>
        </div>
        <div class="form-group">
          <label for="f-sort">Sort Results</label>
          <select id="f-sort" name="sort" class="form-control">
            <option value="featured" <?= $filters['sort'] === 'featured' ? 'selected' : '' ?>>Featured &amp; Verified</option>
            <option value="rent_asc" <?= $filters['sort'] === 'rent_asc' ? 'selected' : '' ?>>Annual Rent: Low to High</option>
            <option value="rent_desc" <?= $filters['sort'] === 'rent_desc' ? 'selected' : '' ?>>Annual Rent: High to Low</option>
            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest Listings</option>
          </select>
        </div>
        <div class="form-group" style="justify-content:flex-end;flex-direction:row;align-items:flex-end;gap:8px;">
          <button type="submit" class="btn btn-primary" style="flex:1;">Apply Filters</button>
          <button type="button" id="reset-filters-btn" class="btn btn-outline">Reset</button>
        </div>
      </form>
    </div>

    <div class="section-header-row" style="margin-bottom:16px;">
      <div id="results-summary" class="text-small" style="font-weight:600;color:var(--navy);">
        Loading verified listings...
      </div>
      <div style="display:flex;gap:8px;">
        <button type="button" class="btn btn-outline btn-sm" id="toggle-map-btn">Show Kano Property Map</button>
        <a href="/compare.php" class="btn btn-outline btn-sm">Open Comparison</a>
      </div>
    </div>

    <div id="map-panel" class="kano-map-wrap" style="display:none;margin-bottom:24px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;gap:12px;flex-wrap:wrap;">
        <div>
          <strong style="color:var(--navy);">Kano Metropolitan Verified Property Map</strong>
          <div class="text-small text-muted">Click any marker to preview property details and annual rent.</div>
        </div>
        <span class="badge badge-neutral" id="map-pin-count">0 pins plotted</span>
      </div>
      <div class="kano-map-canvas" id="kano-map-canvas"></div>
    </div>

    <div id="discovery-loading" class="panel" style="display:none;text-align:center;">
      Searching KSHRA verified property registry...
    </div>

    <div id="discovery-grid" class="grid-3"></div>
    <div id="discovery-empty" class="panel" style="display:none;text-align:center;padding:40px 24px;">
      <h3>No properties match your current filters</h3>
      <p class="text-muted">Try increasing the maximum annual rent or clearing one of the neighborhood/type filters.</p>
      <button type="button" class="btn btn-outline" id="empty-reset-btn">Clear All Filters</button>
    </div>
    <div id="discovery-pagination" class="pagination"></div>
  </div>
</section>

<script src="/assets/js/discovery.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
