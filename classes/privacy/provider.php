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
// You should have received a copy of the GNU General Public License along with Moodle.
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Lang strings.
 *
 * This files lists lang strings related to enrol_mercadopagoar.
 *
 * @package   enrol_mercadopagoar
 * @copyright 2019 Jonathan López <jonathan.lopez.garcia@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_mercadopagoar\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy Subsystem implementation for enrol_mercadopagoar.
 *
 * @copyright 2018 Shamim Rezaie <shamim@moodle.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    // Transactions store user data.
    \core_privacy\local\metadata\provider,

    // This plugin is capable of determining which users have data within it.
    \core_privacy\local\request\core_userlist_provider,

    // The enrolment plugin contains user's transactions.
    \core_privacy\local\request\plugin\provider {
    /**
     * Returns meta data about this system.
     *
     * @param  collection $collection
     *            The initialised collection to add items to.
     * @return collection A listing of user data stored through this system.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_external_location_link(
            'mercadopago.co',
            [
            'preference_id' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:preference_id',
            'courseid' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:courseid',
            'userid' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:userid',
            'instanceid' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:instanceid',
            'amount' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:amount',
            'contextid' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:contextid',
            'payment_status' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:paymen_status',
            'payment_status_detail' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:payment_status_detail',
            'external_reference' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:external_reference',
            'payment_id' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:payment_id',
            'auth_json' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:auth_json',
            'timeupdated' => 'privacy:metadata:enrol_mercadopagoar:mercadopago:timeupdated',
            ],
            'privacy:metadata:enrol_mercadopagoar:mercadopago'
        );

        // The enrol_mercadopagoar has a DB table that contains user data.
        $collection->add_database_table(
            'enrol_mercadopagoar',
            [
            'preference_id' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:preference_id',
            'courseid' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:courseid',
            'userid' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:userid',
            'instanceid' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:instanceid',
            'amount' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:amount',
            'contextid' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:contextid',
            'external_reference' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:external_reference',
            'payment_status' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:payment_status',
            'payment_status_detail' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:payment_status_detail',
            'payment_id' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:payment_id',
            'auth_json' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:auth_json',
            'timeupdated' => 'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar:timeupdated',
            ],
            'privacy:metadata:enrol_mercadopagoar:enrol_mercadopagoar'
        );

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param  int $userid
     *            The user to search.
     * @return contextlist The contextlist containing the list of contexts used in this plugin.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        // Values of ep.receiver_email and ep.business are already normalised to lowercase characters by PayPal,
        // therefore there is no need to use LOWER() on them in the following query.
        $sql = "SELECT ctx.id
                  FROM {enrol_mercadopagoar} ep
                  JOIN {enrol} e ON ep.instanceid = e.id
                  JOIN {context} ctx ON e.courseid = ctx.instanceid AND ctx.contextlevel = :contextcourse
                  JOIN {user} u ON u.id = ep.userid
                  WHERE u.id = :userid";
        $params = [
            'contextcourse' => CONTEXT_COURSE,
            'userid' => $userid,
        ];

        $contextlist->add_from_sql($sql, $params);

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist
     *            The userlist containing the list of users who have data in this context/plugin combination.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();

        if (!$context instanceof \context_course) {
            return;
        }

        // Values of ep.receiver_email and ep.business are already normalised to lowercase characters by PayPal,
        // therefore there is no need to use LOWER() on them in the following query.
        $sql = "SELECT u.id
                  FROM {enrol_mercadopagoar} ep
                  JOIN {enrol} e ON ep.instanceid = e.id
                  JOIN {user} u ON ep.userid = u.id
                 WHERE e.courseid = :courseid";
        $params = [
            'courseid' => $context->instanceid,
        ];

        $userlist->add_from_sql('id', $sql, $params);
    }

    /**
     * Export all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist
     *            The approved contexts to export information for.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $user = $contextlist->get_user();

        [$contextsql, $contextparams] = $DB->get_in_or_equal($contextlist->get_contextids(), SQL_PARAMS_NAMED);

        // Values of ep.receiver_email and ep.business are already normalised to lowercase characters by PayPal,
        // therefore there is no need to use LOWER() on them in the following query.
        $sql = "SELECT ep.*
                  FROM {enrol_mercadopagoar} ep
                  JOIN {enrol} e ON ep.instanceid = e.id
                  JOIN {context} ctx ON e.courseid = ctx.instanceid AND ctx.contextlevel = :contextcourse
                  JOIN {user} u ON u.id = ep.userid
                 WHERE ctx.id {$contextsql} AND u.id = :userid
              ORDER BY e.courseid";

        $params = [
            'contextcourse' => CONTEXT_COURSE,
            'userid' => $user->id,
        ];
        $params += $contextparams;

        // Reference to the course seen in the last iteration of the loop. By comparing this with the current record, and
        // because we know the results are ordered, we know when we've moved to the PayPal transactions for a new course
        // and therefore when we can export the complete data for the last course.
        $lastcourseid = null;

        $strtransactions = get_string('transactions', 'enrol_mercadopagoar');
        $transactions = [];
        $payrecords = $DB->get_recordset_sql($sql, $params);
        foreach ($payrecords as $payrecord) {
            if ($lastcourseid != $payrecord->courseid) {
                if (!empty($transactions)) {
                    $coursecontext = \context_course::instance($payrecord->courseid);
                    writer::with_context($coursecontext)->export_data(
                        [
                        $strtransactions,
                        ],
                        (object) [
                            'transactions' => $transactions,
                        ]
                    );
                }
                $transactions = [];
            }

            $transaction = (object) [
                'preference_id' => $payrecord->preference_id,
                'courseid' => $payrecord->courseid,
                'userid' => $payrecord->userid,
                'amount' => $payrecord->amount,
                'contextid' => $payrecord->contextid,
                'external_reference' => $payrecord->external_reference,
                'instanceid' => $payrecord->instanceid,
                'payment_status' => $payrecord->payment_status,
                'payment_status_detail' => $payrecord->payment_status_detail,
                'payment_id' => $payrecord->payment_id,
                'auth_json' => $payrecord->auth_json,
                'timeupdated' => \core_privacy\local\request\transform::datetime($payrecord->timeupdated),
            ];
            if ($payrecord->userid == $user->id) {
                $transaction->userid = $payrecord->userid;
            }

            $transactions[] = $payrecord;

            $lastcourseid = $payrecord->courseid;
        }
        $payrecords->close();

        // The data for the last activity won't have been written yet, so make sure to write it now!
        if (!empty($transactions)) {
            $coursecontext = \context_course::instance($payrecord->courseid);
            writer::with_context($coursecontext)->export_data(
                [
                $strtransactions,
                ],
                (object) [
                    'transactions' => $transactions,
                ]
            );
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param \context $context
     *            The specific context to delete data for.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if (!$context instanceof \context_course) {
            return;
        }

        $DB->delete_records(
            'enrol_mercadopagoar',
            [
            'courseid' => $context->instanceid,
            ]
        );
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist
     *            The approved contexts and user information to delete information for.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $user = $contextlist->get_user();

        $contexts = $contextlist->get_contexts();
        $courseids = [];
        foreach ($contexts as $context) {
            if ($context instanceof \context_course) {
                $courseids[] = $context->instanceid;
            }
        }

        [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);

        $select = "userid = :userid AND courseid $insql";
        $params = $inparams + [
            'userid' => $user->id,
        ];
        $DB->delete_records_select('enrol_mercadopagoar', $select, $params);

        // We do not want to delete the payment record when the user is just the receiver of payment.
        // In that case, we just delete the receiver's info from the transaction record.
    }

    /**
     * Delete user data for the selected users in a context.
     *
     * @param approved_userlist $userlist Approved users and context.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();

        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }
    }
}
