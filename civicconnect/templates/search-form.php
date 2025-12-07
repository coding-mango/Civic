<?php
/**
 * Search Form Template
 */

if (!defined('ABSPATH')) exit;
?>

<div class="civic-search-form">
    <form id="civic-search" action="<?php echo esc_url(home_url('/')); ?>" method="get">
        <div class="search-input-group">
            <input type="text" name="s" id="civic-search-input" placeholder="Search events, requests, announcements..." required>
            <input type="hidden" name="post_type" value="civic_event,civic_announcement,civic_request,civic_service">
            <button type="submit" class="civic-search-button">🔍 Search</button>
        </div>
    </form>
    <div id="civic-search-results"></div>
</div>

<style>
.civic-search-form {
    max-width: 800px;
    margin: 0 auto;
}

.search-input-group {
    display: flex;
    gap: 10px;
}

#civic-search-input {
    flex: 1;
    padding: 15px 20px;
    font-size: 16px;
    border: 2px solid #ddd;
    border-radius: 10px;
}

.civic-search-button {
    padding: 15px 30px;
    background: #667eea;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    cursor: pointer;
}

.civic-search-button:hover {
    background: #5568d3;
}
</style>
