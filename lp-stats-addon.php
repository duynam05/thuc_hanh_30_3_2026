<?php
/**
 * Plugin Name: LearnPress Stats Dashboard
 * Description: Plugin thống kê LearnPress
 * Version: 1.0
 * Author: Trịnh Duy Nam
 */

function lp_stats_get_data() {
    global $wpdb;

    // 1. Tổng số khóa học
    $total_courses = wp_count_posts('lp_course')->publish;

    // 2. Tổng học viên
    $students = $wpdb->get_var("
        SELECT COUNT(DISTINCT user_id)
        FROM {$wpdb->prefix}learnpress_user_items
        WHERE item_type = 'lp_course'
    ");

    // 3. Khóa học hoàn thành
    $completed = $wpdb->get_var("
        SELECT COUNT(*)
        FROM {$wpdb->prefix}learnpress_user_items
        WHERE status = 'completed'
        AND item_type = 'lp_course'
    ");

    return [
        'courses' => $total_courses,
        'students' => $students,
        'completed' => $completed
    ];
}

function lp_stats_dashboard_widget() {
    $data = lp_stats_get_data();

    echo "<h3>Thống kê LearnPress</h3>";
    echo "<p>Tổng khóa học: {$data['courses']}</p>";
    echo "<p>Tổng học viên: {$data['students']}</p>";
    echo "<p>Hoàn thành: {$data['completed']}</p>";
}

function lp_stats_add_dashboard_widget() {
    wp_add_dashboard_widget(
        'lp_stats_widget',
        'LearnPress Stats',
        'lp_stats_dashboard_widget'
    );
}

add_action('wp_dashboard_setup', 'lp_stats_add_dashboard_widget');

function lp_stats_shortcode() {
    $data = lp_stats_get_data();

    return "
    <div style='background:#f5f5f5;padding:20px'>
        <h3>Thống kê hệ thống</h3>
        <p>Khóa học: {$data['courses']}</p>
        <p>Học viên: {$data['students']}</p>
        <p>Hoàn thành: {$data['completed']}</p>
    </div>
    ";
}

add_shortcode('lp_total_stats', 'lp_stats_shortcode');

function lp_custom_notification_bar() {

    if (!is_singular('lp_course')) return;

    if (is_user_logged_in()) {
        $user = wp_get_current_user();
        $message = "Chào {$user->display_name}, bạn đã sẵn sàng bắt đầu bài học hôm nay chưa?";
    } else {
        $message = "Đăng nhập để lưu tiến độ học tập!";
    }

    echo "<div class='lp-notice-bar'>{$message}</div>";
}
add_action('wp_body_open', 'lp_custom_notification_bar');

function lp_course_info_shortcode($atts) {
    global $wpdb;

    $atts = shortcode_atts([
        'id' => 0
    ], $atts);

    $course_id = intval($atts['id']);

    if (!$course_id) return "Thiếu ID khóa học";

    // Đếm số lesson
    $lessons = $wpdb->get_var("
        SELECT COUNT(*)
        FROM {$wpdb->prefix}learnpress_section_items si
        JOIN {$wpdb->prefix}posts p ON si.item_id = p.ID
        WHERE si.item_type = 'lp_lesson'
        AND si.section_id IN (
            SELECT section_id FROM {$wpdb->prefix}learnpress_sections
            WHERE section_course_id = $course_id
        )
    ");

    // Lấy duration
    $duration = get_post_meta($course_id, '_lp_duration', true);
    if (!$duration) $duration = "Chưa cập nhật";

    // Trạng thái user
    $status = "Chưa đăng ký";

    if (is_user_logged_in()) {
        $user_id = get_current_user_id();

        $user_status = $wpdb->get_var("
            SELECT status
            FROM {$wpdb->prefix}learnpress_user_items
            WHERE user_id = $user_id
            AND item_id = $course_id
            AND item_type = 'lp_course'
        ");

        if ($user_status == 'enrolled') $status = "Đã đăng ký";
        if ($user_status == 'completed') $status = "Đã hoàn thành";
    }

    return "
    <div class='lp-course-info'>
        <h3>Thông tin khóa học</h3>
        <p><strong>Số bài học:</strong> $lessons</p>
        <p><strong>Thời lượng:</strong> $duration</p>
        <p><strong>Trạng thái:</strong> $status</p>
    </div>
    ";
}
add_shortcode('lp_course_info', 'lp_course_info_shortcode');

function lp_custom_styles() {
    echo "
    <style>
        .lp-notice-bar {
            background: #ff9800;
            color: white;
            padding: 12px;
            text-align: center;
            font-weight: bold;
        }

        /* Nút Enroll */
        .lp-button {
            background-color: #4CAF50 !important;
            border-color: #4CAF50 !important;
        }

        /* Nút Finish Course */
        .lp-course-buttons button {
            background-color: #ff5722 !important;
            color: white !important;
        }

        .lp-course-info {
            border: 1px solid #ddd;
            padding: 15px;
            margin-top: 15px;
            background: #f9f9f9;
        }
    </style>
    ";
}
add_action('wp_head', 'lp_custom_styles');