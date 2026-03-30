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