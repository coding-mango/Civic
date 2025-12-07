<?php
/**
 * Admin Analytics Template
 */

if (!defined('ABSPATH')) exit;

$analytics = new Civic_Analytics();
$stats = $analytics->get_dashboard_stats(30);
$payment_stats = Civic_Payments::get_payment_stats();
?>

<div class="wrap civic-analytics-page">
    <h1>CivicConnect Analytics</h1>

    <div class="civic-analytics-header">
        <div class="date-range-selector">
            <label>Date Range:</label>
            <select id="civic-date-range">
                <option value="7">Last 7 Days</option>
                <option value="30" selected>Last 30 Days</option>
                <option value="90">Last 90 Days</option>
                <option value="365">Last Year</option>
            </select>
        </div>
        <a href="<?php echo admin_url('admin.php?civic_export=requests'); ?>" class="button button-primary">Export CSV</a>
    </div>

    <div class="civic-analytics-grid">
        <div class="analytics-card">
            <h2>Requests by Status</h2>
            <canvas id="statusChart"></canvas>
        </div>

        <div class="analytics-card">
            <h2>Requests by Category</h2>
            <canvas id="categoryChart"></canvas>
        </div>

        <div class="analytics-card full-width">
            <h2>Requests Over Time</h2>
            <canvas id="timeChart"></canvas>
        </div>

        <div class="analytics-card">
            <h2>Performance Metrics</h2>
            <div class="metrics-list">
                <div class="metric-item">
                    <span class="metric-label">Completion Rate</span>
                    <span class="metric-value"><?php echo esc_html($stats['completion_rate']); ?>%</span>
                </div>
                <div class="metric-item">
                    <span class="metric-label">Avg Response Time</span>
                    <span class="metric-value"><?php echo esc_html($stats['average_response_time']); ?> hrs</span>
                </div>
                <div class="metric-item">
                    <span class="metric-label">Total Requests</span>
                    <span class="metric-value"><?php echo esc_html($stats['overview']['total_requests']); ?></span>
                </div>
            </div>
        </div>

        <?php if (get_option('civic_enable_payments') === 'yes'): ?>
        <div class="analytics-card">
            <h2>Payment Statistics</h2>
            <div class="metrics-list">
                <div class="metric-item">
                    <span class="metric-label">Total Revenue</span>
                    <span class="metric-value">$<?php echo number_format($payment_stats['total_revenue'], 2); ?></span>
                </div>
                <div class="metric-item">
                    <span class="metric-label">Successful Payments</span>
                    <span class="metric-value"><?php echo esc_html($payment_stats['successful_payments']); ?></span>
                </div>
                <div class="metric-item">
                    <span class="metric-label">Failed Payments</span>
                    <span class="metric-value"><?php echo esc_html($payment_stats['failed_payments']); ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Requests by Status Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'In Progress', 'Completed', 'Closed'],
            datasets: [{
                data: <?php echo json_encode(array_values($stats['requests_by_status'])); ?>,
                backgroundColor: ['#ffc107', '#17a2b8', '#28a745', '#6c757d']
            }]
        }
    });

    // Requests by Category Chart
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    new Chart(categoryCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_keys($stats['requests_by_category'])); ?>,
            datasets: [{
                label: 'Requests',
                data: <?php echo json_encode(array_values($stats['requests_by_category'])); ?>,
                backgroundColor: '#667eea'
            }]
        },
        options: {
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // Requests Over Time Chart
    const timeCtx = document.getElementById('timeChart').getContext('2d');
    new Chart(timeCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_keys($stats['requests_over_time'])); ?>,
            datasets: [{
                label: 'Requests',
                data: <?php echo json_encode(array_values($stats['requests_over_time'])); ?>,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                fill: true
            }]
        },
        options: {
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
});
</script>

<style>
.civic-analytics-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 20px 0;
}

.civic-analytics-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-top: 30px;
}

.analytics-card {
    background: #fff;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.analytics-card.full-width {
    grid-column: 1 / -1;
}

.analytics-card h2 {
    margin-top: 0;
    margin-bottom: 20px;
    color: #333;
}

.metrics-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.metric-item {
    display: flex;
    justify-content: space-between;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 5px;
}

.metric-label {
    color: #666;
}

.metric-value {
    font-weight: bold;
    font-size: 20px;
    color: #667eea;
}
</style>
