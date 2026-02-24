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

/**
 * Course activities displayed as visual cards.
 *
 * @package    local_courseactivities
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/course/lib.php');

$courseid = required_param('id', PARAM_INT);
$sectionfilter = optional_param('section', 0, PARAM_INT);
$modtypefilter = optional_param('modtype', '', PARAM_ALPHANUMEXT);

$course = get_course($courseid);
$context = context_course::instance($courseid);

require_login($course);
require_capability('local/courseactivities:view', $context);

// Page setup.
$PAGE->set_url(new moodle_url('/local/courseactivities/index.php', ['id' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_title(get_string('pageheading', 'local_courseactivities') . ' - ' . $course->fullname);
$PAGE->set_heading($course->fullname);
$PAGE->set_pagelayout('incourse');

// Mark navigation node as active.
if ($node = $PAGE->navigation->find('local_courseactivities', navigation_node::TYPE_CUSTOM)) {
    $node->make_active();
}

// Fetch course activities via get_fast_modinfo.
$modinfo = get_fast_modinfo($course);

// Get course overview image.
$courseimage = '';
$fs = get_file_storage();
$files = $fs->get_area_files(
    $context->id, 'course', 'overviewfiles',
    false, 'filesize DESC', false
);
foreach ($files as $file) {
    if ($file->is_valid_image()) {
        $courseimage = moodle_url::make_pluginfile_url(
            $file->get_contextid(), 'course', 'overviewfiles',
            null, $file->get_filepath(), $file->get_filename()
        )->out(false);
        break;
    }
}

// Build filter options for sections and module types.
$sectionoptions = [];
$modtypeoptions = [];
$seenmods = [];

foreach ($modinfo->get_section_info_all() as $section) {
    if ($section->section == 0 && empty($section->name)) {
        continue;
    }
    $sectionoptions[$section->section] = get_section_name($course, $section);
}

// Build activity list.
$activities = [];
foreach ($modinfo->cms as $cm) {
    if (!$cm->uservisible || !$cm->has_view() || $cm->deletioninprogress) {
        continue;
    }

    // Collect module types for filter.
    if (!isset($seenmods[$cm->modname])) {
        $seenmods[$cm->modname] = get_string('modulename', 'mod_' . $cm->modname);
    }

    // Apply section filter.
    if ($sectionfilter > 0 && $cm->sectionnum != $sectionfilter) {
        continue;
    }

    // Apply module type filter.
    if (!empty($modtypefilter) && $cm->modname !== $modtypefilter) {
        continue;
    }

    // Section name.
    $sectioninfo = $modinfo->get_section_info($cm->sectionnum);
    $sectionname = $sectioninfo ? get_section_name($course, $sectioninfo) : '';

    // Module name.
    $modulename = get_string('modulename', 'mod_' . $cm->modname);

    // Tags.
    $tags = core_tag_tag::get_item_tags_array('core', 'course_modules', $cm->id);
    $tagdata = [];
    foreach ($tags as $tagname) {
        $tagdata[] = ['name' => $tagname];
    }

    // Section color index (0-7 cycle) for visual differentiation.
    $sectioncoloridx = $cm->sectionnum % 8;

    $activities[] = [
        'id'           => $cm->id,
        'activityname' => format_string($cm->name),
        'viewurl'      => $cm->url ? $cm->url->out(false) : '',
        'image'        => $courseimage,
        'sectionname'  => $sectionname,
        'modulename'   => $modulename,
        'modtype'      => $cm->modname,
        'iconurl'      => $cm->get_icon_url()->out(false),
        'tags'         => $tagdata,
        'hastags'      => !empty($tagdata),
        'sectioncolor' => $sectioncoloridx,
    ];
}

asort($seenmods);

// Template data.
$data = [
    'courseid'       => $courseid,
    'coursename'     => format_string($course->fullname),
    'activities'     => $activities,
    'hasactivities'  => !empty($activities),
    'activitycount'  => count($activities),
    'sectionoptions' => [],
    'modtypeoptions' => [],
    'currentsection' => $sectionfilter,
    'currentmodtype' => $modtypefilter,
    'baseurl'        => (new moodle_url('/local/courseactivities/index.php', ['id' => $courseid]))->out(false),
];

// Build section filter options for template.
$data['sectionoptions'][] = [
    'value'    => 0,
    'label'    => get_string('allsections', 'local_courseactivities'),
    'selected' => ($sectionfilter == 0),
];
foreach ($sectionoptions as $num => $name) {
    $data['sectionoptions'][] = [
        'value'    => $num,
        'label'    => $name,
        'selected' => ($sectionfilter == $num),
    ];
}

// Build module type filter options for template.
$data['modtypeoptions'][] = [
    'value'    => '',
    'label'    => get_string('alltypes', 'local_courseactivities'),
    'selected' => ($modtypefilter === ''),
];
foreach ($seenmods as $modname => $modlabel) {
    $data['modtypeoptions'][] = [
        'value'    => $modname,
        'label'    => $modlabel,
        'selected' => ($modtypefilter === $modname),
    ];
}

// Render.
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_courseactivities/page', $data);
echo $OUTPUT->footer();
