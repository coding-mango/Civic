<?php
/**
 * Admin Dashboard Template
 */

if (!defined('ABSPATH')) exit;

$analytics = new Civic_Analytics();
$stats = $analytics->get_dashboard_stats(30);
?>

<div class="wrap civic-admin-dashboard">
    <h1>CivicConnect Dashboard</h1>

    <div class="civic-stats-grid">
        <div class="civic-stat-card">
            <div class="stat-icon">📅</div>
            <div class="stat-content">
                <h3><?php echo esc_html($stats['overview']['upcoming_events']); ?></h3>
                <p>Upcoming Events</p>
            </div>
        </div>

        <div class="civic-stat-card">
            <div class="stat-icon">📝</div>
            <div class="stat-content">
                <h3><?php echo esc_html($stats['overview']['total_requests']); ?></h3>
                <p>Total Requests</p>
            </div>
        </div>

        <div class="civic-stat-card">
            <div class="stat-icon">⏳</div>
            <div class="stat-content">
                <h3><?php echo esc_html($stats['overview']['pending_requests']); ?></h3>
                <p>Pending Requests</p>
            </div>
        </div>

        <div class="civic-stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-content">
                <h3><?php echo esc_html($stats['overview']['completed_requests']); ?></h3>
                <p>Completed Requests</p>
            </div>
        </div>

        <div class="civic-stat-card">
            <div class="stat-icon">📢</div>
            <div class="stat-content">
                <h3><?php echo esc_html($stats['overview']['total_announcements']); ?></h3>
                <p>Announcements</p>
            </div>
        </div>

        <div class="civic-stat-card">
            <div class="stat-icon">🏛️</div>
            <div class="stat-content">
                <h3><?php echo esc_html($stats['overview']['total_services']); ?></h3>
                <p>Public Services</p>
            </div>
        </div>
    </div>

    <div class="civic-dashboard-row">
        <div class="civic-dashboard-col">
            <div class="civic-card">
                <h2>Recent Service Requests</h2>
                <?php
                $recent_requests = get_posts(array(
                    'post_type' => 'civic_request',
                    'posts_per_page' => 5,
                    'post_status' => 'publish'
                ));

                if ($recent_requests): ?>
                    <table class="civic-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_requests as $request):
                                $status_terms = get_the_terms($request->ID, 'request_status');
                                $status = $status_terms ? $status_terms[0]->name : 'Pending';
                            ?>
                                <tr>
                                    <td><?php echo str_pad($request->ID, 6, '0', STR_PAD_LEFT); ?></td>
                                    <td><a href="<?php echo get_edit_post_link($request->ID); ?>"><?php echo esc_html($request->post_title); ?></a></td>
                                    <td><span class="status-badge status-<?php echo esc_attr(strtolower($status)); ?>"><?php echo esc_html($status); ?></span></td>
                                    <td><?php echo date('M j, Y', strtotime($request->post_date)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No requests yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="civic-dashboard-col">
            <div class="civic-card">
                <h2>Upcoming Events</h2>
                <?php
                $upcoming_events = get_posts(array(
                    'post_type' => 'civic_event',
                    'posts_per_page' => 5,
                    'post_status' => 'publish',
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

                if ($upcoming_events): ?>
                    <ul class="civic-event-list">
                        <?php foreach ($upcoming_events as $event):
                            $event_date = get_post_meta($event->ID, 'event_date', true);
                            $event_time = get_post_meta($event->ID, 'event_time', true);
                        ?>
                            <li>
                                <strong><?php echo esc_html($event->post_title); ?></strong><br>
                                <small><?php echo date('F j, Y', strtotime($event_date)) . ' at ' . $event_time; ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No upcoming events.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="civic-quick-actions">
        <h2>Quick Actions</h2>
        <div class="civic-actions-grid">
            <a href="<?php echo admin_url('post-new.php?post_type=civic_event'); ?>" class="civic-action-button">
                <span class="dashicons dashicons-calendar-alt"></span>
                Add New Event
            </a>
            <a href="<?php echo admin_url('post-new.php?post_type=civic_announcement'); ?>" class="civic-action-button">
                <span class="dashicons dashicons-megaphone"></span>
                Create Announcement
            </a>
            <a href="<?php echo admin_url('post-new.php?post_type=civic_service'); ?>" class="civic-action-button">
                <span class="dashicons dashicons-archive"></span>
                Add Service
            </a>
            <a href="<?php echo admin_url('admin.php?page=civic-analytics'); ?>" class="civic-action-button">
                <span class="dashicons dashicons-chart-bar"></span>
                View Analytics
            </a>
        </div>
    </div>
</div>

<style>
.civic-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin: 30px 0;
}

.civic-stat-card {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    display: flex;
    align-items: center;
    gap: 15px;
}

.stat-icon {
    font-size: 40px;
}

.stat-content h3 {
    margin: 0;
    font-size: 32px;
    color: #667eea;
}

.stat-content p {
    margin: 5px 0 0 0;
    color: #666;
}

.civic-dashboard-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin: 30px 0;
}

.civic-card {
    background: #fff;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.civic-card h2 {
    margin-top: 0;
    color: #333;
}

.civic-table {
    width: 100%;
    border-collapse: collapse;
}

.civic-table th {
    text-align: left;
    padding: 10px;
    border-bottom: 2px solid #eee;
    color: #666;
}

.civic-table td {
    padding: 10px;
    border-bottom: 1px solid #eee;
}

.status-badge {
    padding: 5px 10px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: bold;
}

.status-pending {
    background: #fef3cd;
    color: #856404;
}

.status-in-progress {
    background: #cfe2ff;
    color: #084298;
}

.status-completed {
    background: #d1e7dd;
    color: #0f5132;
}

.civic-event-list {
    list-style: none;
    padding: 0;
}

.civic-event-list li {
    padding: 15px;
    border-bottom: 1px solid #eee;
}

.civic-event-list li:last-child {
    border-bottom: none;
}

.civic-quick-actions {
    margin: 30px 0;
}

.civic-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-top: 20px;
}

.civic-action-button {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    transition: transform 0.2s;
}

.civic-action-button:hover {
    transform: translateY(-2px);
    color: #fff;
}

.civic-action-button .dashicons {
    font-size: 30px;
    width: 30px;
    height: 30px;
}
</style>
