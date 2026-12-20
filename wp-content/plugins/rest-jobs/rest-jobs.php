<?php
/**
 * Plugin Name:       Rest Jobs
 * Description:       Jobs at the venues: position, venue, type, pay and how to apply, with JobPosting structured data so openings appear in job search.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  rest-core
 * Author:            Grepic Corporation
 * License:           GPL-2.0-or-later
 * Text Domain:       rest-jobs
 * Rest Group:        Content
 *
 * @package Grepic\Rest
 */

defined( 'ABSPATH' ) || exit;

use Grepic\RestCore\Registry;

add_action(
	'rest_core_init',
	static function ( Registry $r ) {
		$r->content_type(
			'rest_job',
			array(
				'label'    => __( 'Jobs', 'rest-jobs' ),
				'singular' => __( 'Job', 'rest-jobs' ),
				'slug'     => 'jobs',
				'icon'     => 'dashicons-id-alt',
				'fields'   => array(
					'venue'         => array(
						'type'      => 'post',
						'post_type' => 'rest_venue',
						'label'     => __( 'Venue', 'rest-jobs' ),
					),
					'employment'    => array(
						'type'    => 'select',
						'label'   => __( 'Type', 'rest-jobs' ),
						'options' => array(
							'FULL_TIME' => __( 'Full time', 'rest-jobs' ),
							'PART_TIME' => __( 'Part time', 'rest-jobs' ),
							'TEMPORARY' => __( 'Seasonal or temporary', 'rest-jobs' ),
						),
					),
					'pay'           => array( 'label' => __( 'Pay', 'rest-jobs' ) ),
					'apply_email'   => array(
						'type'  => 'email',
						'label' => __( 'Apply by email', 'rest-jobs' ),
					),
					'valid_through' => array(
						'type'  => 'date',
						'label' => __( 'Open until', 'rest-jobs' ),
					),
				),
				'schema'   => static function ( WP_Post $p ) {
					$venue = (int) Registry::get( $p->ID, 'venue' );
					return array_filter(
						array(
							'@type'              => 'JobPosting',
							'title'              => get_the_title( $p ),
							'description'        => wp_strip_all_tags( $p->post_content ) ?: get_the_title( $p ),
							'datePosted'         => get_the_date( 'Y-m-d', $p ),
							'validThrough'       => Registry::get( $p->ID, 'valid_through' ),
							'employmentType'     => Registry::get( $p->ID, 'employment' ),
							'hiringOrganization' => array(
								'@type'  => 'Organization',
								'name'   => get_bloginfo( 'name' ),
								'sameAs' => home_url( '/' ),
							),
							'jobLocation'        => $venue ? array(
								'@type'   => 'Place',
								'address' => Registry::get( $venue, 'address' ),
							) : null,
						)
					);
				},
			)
		);
	}
);
