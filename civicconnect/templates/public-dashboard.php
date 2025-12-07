<?php
/**
 * Public Dashboard Template
 */

if (!defined('ABSPATH')) exit;

$upcoming_events = get_posts(array(
    'post_type' => 'civic_event',
    'posts_per_page' => 3,
    'meta_key' => 'event_date',
    'orderby' => 'meta_value',
    'order' => 'ASC',
    'meta_query' => array(
        array(
            'key' => 'event_date',
            'value' => current_time('Y-m-d'),
            'compare' => '>=',
            'type' => 'DATE'
        )
    )
));

$recent_announcements = get_posts(array(
    'post_type' => 'civic_announcement',
    'posts_per_page' => 3
));
?>

<div class="civic-public-dashboard">
    <div class="civic-hero">
        <h1>Welcome to <?php echo esc_html(get_option('civic_city', 'CivicConnect')); ?></h1>
        <p>Your community engagement platform</p>
    </div>

    <div class="civic-dashboard-grid">
        <!-- Submit Request -->
        <div class="civic-feature-card">
            <div class="feature-icon">📝</div>
            <h3>Submit a Request</h3>
            <p>Report issues, request services, or submit feedback to your community.</p>
            <a href="#request-form" class="civic-button">Submit Request</a>
        </div>

        <!-- View Events -->
        <div class="civic-feature-card">
            <div class="feature-icon">📅</div>
            <h3>Community Events</h3>
            <p>Stay informed about upcoming events and activities in your area.</p>
            <a href="#events" class="civic-button">View Events</a>
        </div>

        <!-- Public Services -->
        <div class="civic-feature-card">
            <div class="feature-icon">🏛️</div>
            <h3>Public Services</h3>
            <p>Access information about available public services and resources.</p>
            <a href="<?php echo get_post_type_archive_link('civic_service'); ?>" class="civic-button">Browse Services</a>
        </div>
    </div>

    <!-- Upcoming Events -->
    <?php if ($upcoming_events): ?>
    <div class="civic-section" id="events">
        <h2>Upcoming Events</h2>
        <div class="civic-events-grid">
            <?php foreach ($upcoming_events as $event):
                $event_date = get_post_meta($event->ID, 'event_date', true);
                $event_time = get_post_meta($event->ID, 'event_time', true);
                $event_location = get_post_meta($event->ID, 'event_location', true);
            ?>
                <div class="civic-event-card">
                    <?php if (has_post_thumbnail($event->ID)): ?>
                        <div class="event-image">
                            <?php echo get_the_post_thumbnail($event->ID, 'medium'); ?>
                        </div>
                    <?php endif; ?>
                    <div class="event-content">
                        <div class="event-date">
                            <?php echo date('M j', strtotime($event_date)); ?>
                        </div>
                        <h3><?php echo esc_html($event->post_title); ?></h3>
                        <p class="event-meta">
                            <span>⏰ <?php echo esc_html($event_time); ?></span>
                            <span>📍 <?php echo esc_html($event_location); ?></span>
                        </p>
                        <p><?php echo esc_html(wp_trim_words($event->post_content, 20)); ?></p>
                        <a href="<?php echo get_permalink($event->ID); ?>" class="event-link">Learn More →</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Recent Announcements -->
    <?php if ($recent_announcements): ?>
    <div class="civic-section">
        <h2>Recent Announcements</h2>
        <div class="civic-announcements">
            <?php foreach ($recent_announcements as $announcement): ?>
                <div class="civic-announcement">
                    <h3><?php echo esc_html($announcement->post_title); ?></h3>
                    <p class="announcement-date"><?php echo date('F j, Y', strtotime($announcement->post_date)); ?></p>
                    <p><?php echo esc_html(wp_trim_words($announcement->post_content, 30)); ?></p>
                    <a href="<?php echo get_permalink($announcement->ID); ?>">Read More →</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Request Form Section -->
    <div class="civic-section" id="request-form">
        <h2>Submit a Service Request</h2>
        <?php include CIVIC_PLUGIN_DIR . 'templates/request-form.php'; ?>
    </div>
</div>

<style>
.civic-public-dashboard {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.civic-hero {
    text-align: center;
    padding: 60px 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border-radius: 15px;
    margin-bottom: 40px;
}

.civic-hero h1 {
    font-size: 48px;
    margin: 0 0 15px 0;
}

.civic-dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
    margin-bottom: 60px;
}

.civic-feature-card {
    background: #fff;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    text-align: center;
    transition: transform 0.3s;
}

.civic-feature-card:hover {
    transform: translateY(-5px);
}

.feature-icon {
    font-size: 60px;
    margin-bottom: 20px;
}

.civic-feature-card h3 {
    margin: 0 0 15px 0;
    color: #333;
}

.civic-button {
    display: inline-block;
    padding: 12px 30px;
    background: #667eea;
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    margin-top: 15px;
    transition: background 0.3s;
}

.civic-button:hover {
    background: #5568d3;
    color: #fff;
}

.civic-section {
    margin-bottom: 60px;
}

.civic-section h2 {
    font-size: 32px;
    margin-bottom: 30px;
    color: #333;
}

.civic-events-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 30px;
}

.civic-event-card {
    background: #fff;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.event-image img {
    width: 100%;
    height: 200px;
    object-fit: cover;
}

.event-content {
    padding: 25px;
}

.event-date {
    display: inline-block;
    background: #667eea;
    color: #fff;
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 14px;
    margin-bottom: 15px;
}

.event-meta {
    color: #666;
    font-size: 14px;
    margin: 10px 0;
}

.event-meta span {
    margin-right: 15px;
}

.event-link {
    color: #667eea;
    text-decoration: none;
    font-weight: bold;
}

.civic-announcements {
    display: grid;
    gap: 20px;
}

.civic-announcement {
    background: #fff;
    padding: 25px;
    border-radius: 10px;
    border-left: 4px solid #667eea;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.civic-announcement h3 {
    margin: 0 0 10px 0;
    color: #333;
}

.announcement-date {
    color: #666;
    font-size: 14px;
    margin: 0 0 15px 0;
}

.civic-announcement a {
    color: #667eea;
    text-decoration: none;
    font-weight: bold;
}
</style>
