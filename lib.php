<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

defined('MOODLE_INTERNAL') || die();

/**
 * Add "Activity Cards" link to the course secondary navigation.
 *
 * @param navigation_node $navigation The course navigation node
 */
function local_courseactivities_extend_navigation_course(navigation_node $navigation) {
    global $PAGE;

    $courseid = $PAGE->course->id;
    if ($courseid == SITEID) {
        return;
    }

    $context = context_course::instance($courseid, IGNORE_MISSING);
    if (!$context) {
        return;
    }

    // Only show the tab for users who can edit the course (teachers, managers).
    if (!has_capability('moodle/course:update', $context)) {
        return;
    }

    $url = new moodle_url('/local/courseactivities/index.php', ['id' => $courseid]);
    $node = navigation_node::create(
        get_string('pluginname', 'local_courseactivities'),
        $url,
        navigation_node::TYPE_CUSTOM,
        null,
        'local_courseactivities',
        new pix_icon('i/course', '')
    );
    $navigation->add_node($node);
}

// Student redirect removed — format_cards course format now handles card display directly.
