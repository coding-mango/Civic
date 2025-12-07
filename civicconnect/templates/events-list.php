<?php
/**
 * Events List Template
 */

if (!defined('ABSPATH')) exit;

$args = array(
    'post_type' => 'civic_event',
    'posts_per_page' => isset($atts['limit']) ? $atts['limit'] : 10,
    'post_status' => 'publish'
);

if (!empty($atts['category'])) {
    $args['tax_query'] = array(
        array(
            'taxonomy' => 'event_category',
            'field' => 'slug',
            'terms' => $atts['category']
        )
    );
}

$events = new WP_Query($args);
?>

<div class="civic-events-list">
    <?php if ($events->have_posts()): ?>
        <?php while ($events->have_posts()): $events->the_post();
            $event_date = get_post_meta(get_the_ID(), 'event_date', true);
            $event_time = get_post_meta(get_the_ID(), 'event_time', true);
            $event_location = get_post_meta(get_the_ID(), 'event_location', true);
        ?>
            <div class="civic-event-item">
                <?php if (has_post_thumbnail()): ?>
                    <div class="event-thumbnail">
                        <?php the_post_thumbnail('medium'); ?>
                    </div>
                <?php endif; ?>
                <div class="event-details">
                    <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                    <div class="event-meta">
                        <span class="event-date">📅 <?php echo date('F j, Y', strtotime($event_date)); ?></span>
                        <span class="event-time">⏰ <?php echo esc_html($event_time); ?></span>
                        <span class="event-location">📍 <?php echo esc_html($event_location); ?></span>
                    </div>
                    <p><?php echo wp_trim_words(get_the_content(), 30); ?></p>
                    <a href="<?php the_permalink(); ?>" class="event-more">Learn More →</a>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No events found.</p>
    <?php endif; ?>
    <?php wp_reset_postdata(); ?>
</div>

<style>
.civic-events-list {
    display: grid;
    gap: 30px;
}

.civic-event-item {
    display: flex;
    gap: 20px;
    background: #fff;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.event-thumbnail {
    flex-shrink: 0;
}

.event-thumbnail img {
    width: 250px;
    height: 180px;
    object-fit: cover;
    border-radius: 8px;
}

.event-details h3 {
    margin: 0 0 15px 0;
}

.event-details h3 a {
    color: #333;
    text-decoration: none;
}

.event-meta {
    display: flex;
    gap: 20px;
    margin: 15px 0;
    color: #666;
    font-size: 14px;
}

.event-more {
    color: #667eea;
    text-decoration: none;
    font-weight: bold;
}
</style>
