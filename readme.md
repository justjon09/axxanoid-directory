# Axxanoid Directory

**Contributors:** Axxanoid Studios LLC  
**License:** GPL-2.0-or-later  

Creates and manages a dynamic, B2B-focused "Ego Trap" directory featuring complex custom rating algorithms, standalone Canvas UI routing, silent analytics tracking, an automated WooCommerce dunning engine, and a centralized "Command Brain" for headless Python scrapers.

## Description
The Axxanoid Directory is a fully self-contained B2B lead generation tool. The plugin acts as a centralized database and command center. It uses a custom REST API endpoint to calculate the oldest "Keyword + Location" combination and feeds it to your external Python scraper drones. 

Incoming payloads are automatically categorized based on an admin-defined dictionary. The frontend utilizes a live AJAX-driven filtering system, a proprietary dual-rating system that heavily weights community votes against scraped Google ratings, and fallback Category images to ensure a pristine UI.

Additionally, the plugin tracks profile views and outbound link clicks, and manages its own automated Dunning/Renewal cron job to drive recurring WooCommerce subscriptions.

## The Workflows

### 1. The External Drone Flow (Python)
* The Python script asks the WordPress `/wp-json/axx/v1/next-scrape-target` endpoint for a target (e.g., "dispensary in Tacoma, WA").
* It scrapes Google Places, uses local AI to write an SEO description, and pushes the payload back to WP.
* A secondary Python script asks WP for records missing contact emails, scrapes the business websites, and `PUT`s the emails back.
* A third Python script uses AI to write personalized congratulatory hooks and emails the business owners a link to their new profile.

### 2. The Customer Flow (Business Owner)
* Owner receives the automated email, views their `Free` profile, and clicks the "Claim & Upgrade" banner.
* An AJAX call saves their Listing ID to a WooCommerce Session and redirects them to the Product Landing Page.
* The owner clicks a pricing tier button (wrapped in `<div class="saas-checkout-push">`).
* An AJAX call instantly empties their cart to prevent duplicate items, then pushes them to checkout.
* Upon payment, the WooCommerce hook retrieves the session, flips the listing to `Premium`, assigns their billing email to the listing, and sets the expiration date based on the purchased variation (stacking the time if renewing early).
* **Profile Management:** Premium members unlock a secure "Request Profile Update" modal directly on their listing to submit priority modifications.

### 3. The End User Flow (The Stoner)
* Users navigate the directory using live, AJAX-powered Location and Category dropdowns.
* Profile views and outbound website clicks are silently tracked.
* Users vote using the 5-leaf rating UI, instantly recalculating the weighted average algorithm.

### 4. The Admin Flow
* **Category Mapping:** Admins map raw Google Types to official Directory Categories via a Vue.js drag-and-drop interface.
* **Location Matrix:** Admins manage target scrape Locations. A highly optimized Matrix Table cross-references Locations with Categories to display exactly how many active listings exist per niche.
* **Email Configuration:** Admins configure dynamic scarcity emails using standard shortcode variables (e.g., `[locked_price]`, `[checkout_url]`) which bypass server WAF restrictions.
* **Concierge Ticketing:** Business profile update requests are routed to a self-contained "Update Requests" tab. Admins can review requested changes, verify authorized emails, track workflow statuses (Open, Holding, Resolved), and log internal comments directly within the native WordPress UI, turning the directory into a centralized CRM.

## Required Setup: SaaS Landing Page Buttons
For the clean-cart AJAX interceptor to work correctly, any "Buy Now" or "Add to Cart" links on your Claim Landing Page **must** be wrapped in an element containing the `saas-checkout-push` class. 

Example:
<div class="saas-checkout-push">
    <a href="/checkout/?add-to-cart=18256&quantity=1">Get Started (Quarterly)</a>
</div>

## Configuration & Usage

### The Settings Hub
Navigate to **Axxanoid > Directory > Settings** to access the global configuration:
* **Directory Base Slug:** Define the root URL for the directory (default: `directory`).
* **Community Rating Weight:** Adjust the "Stoner Math" algorithm to define how much weight an internal community vote carries compared to a Google rating.
* **Automated Email Templates:** Configure the dynamic scarcity emails (10-day and 2-day warnings) that the system automatically sends to expiring Premium listings to drive renewals.

### Managing Listings & Subscriptions
Listings can be managed manually or injected programmatically. 
* **Listing Status (The Grift):** Set a listing to "Premium" to automatically hard-pin it to the top of all directory archive and filtered search results. "Free" listings display a "Claim & Upgrade" conversion banner on their single listing page.
* **Grandfathered Pricing:** Assign a specific WooCommerce Product ID and a locked-in price to a Premium listing. When their expiration date approaches, the system automatically emails them a direct `?add-to-cart=` link to renew at their specific grandfathered rate.

## Technical Architecture

* **Template Interception:** The plugin hooks into `template_include` to intercept requests, loading internal `archive` and `single` PHP templates.
* **AJAX Engine:** Handles live grid filtering, community rating submissions, and silent background tracking (page views and outbound website clicks).
* **Data Schema & API:** * **Endpoint:** POST payloads to `/wp-json/wp/v2/axx_dir_listing`. Map AI-generated descriptions to the standard `content` key.
* **Taxonomies:** `directory_location`, `directory_category` (Accepts Term IDs via API).
* **Meta Fields:** Includes base data (`street_address`, `google_rating`), rating math (`as_rating_total`), analytics (`listing_views`, `outbound_clicks`), and subscription mechanics (`premium_expiration_date`, `locked_in_product_id`).