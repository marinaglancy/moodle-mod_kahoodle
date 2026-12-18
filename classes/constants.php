<?php
// This file is part of mod_kahoodle plugin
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

namespace mod_kahoodle;

/**
 * Class constants
 *
 * @package    mod_kahoodle
 * @copyright  Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class constants {
    /** @var int Default value for allow repeat participation */
    public const DEFAULT_ALLOW_REPEAT = 1;

    /**
     * @var int[] Display options stored as JSON in kahoodle.displayoptions, with the values that apply when one is not stored
     *
     * New activities take their defaults from the plugin settings, which default to these values.
     *
     * - showanswercount: show the facilitator how many participants have answered the open question
     * - autoadvance: move on to the results one second after all participants have answered
     * - shufflequestions: put the questions in a random order when a round starts
     */
    public const DISPLAY_OPTIONS = [
        'showanswercount' => 0,
        'autoadvance' => 0,
        'shufflequestions' => 0,
    ];

    /** @var int Default lobby duration in seconds (5 minutes) */
    public const DEFAULT_LOBBY_DURATION = 300;

    /** @var int Default question preview duration in seconds */
    public const DEFAULT_QUESTION_PREVIEW_DURATION = 5;

    /** @var int Default question duration in seconds */
    public const DEFAULT_QUESTION_DURATION = 15;

    /** @var int Default question results display duration in seconds */
    public const DEFAULT_QUESTION_RESULTS_DURATION = 10;

    /** @var int Default revision duration in seconds (5 minutes) */
    public const DEFAULT_REVISION_DURATION = 300;

    /** @var int Maximum total round duration in seconds (3 hours) before auto-archiving */
    public const MAX_ROUND_DURATION = 10800;

    /** @var int Maximum revision stage duration in seconds (15 minutes) before auto-archiving */
    public const MAX_REVISION_DURATION = 900;

    /** @var int Maximum delay in seconds before rank reveal animation is skipped */
    public const MAX_RANK_REVEAL_DELAY = 60;

    /** @var int Default maximum points for fastest correct answer */
    public const DEFAULT_MAX_POINTS = 1000;

    /** @var int Default minimum points for slowest correct answer */
    public const DEFAULT_MIN_POINTS = 500;

    /** @var int Default leaders (leaderboard) display duration in seconds */
    public const DEFAULT_LEADERS_DURATION = 10;

    // Identity modes.
    /** @var int Identity mode: real name and profile picture always shown */
    public const IDENTITYMODE_REALNAME = 0;

    /** @var int Identity mode: optional alias (defaults to real identity) */
    public const IDENTITYMODE_OPTIONAL = 1;

    /** @var int Identity mode: required alias (teacher sees real name in reports) */
    public const IDENTITYMODE_ALIAS = 2;

    /** @var int Identity mode: fully anonymous (no user data logged) */
    public const IDENTITYMODE_ANONYMOUS = 3;

    /** @var int Default identity mode */
    public const DEFAULT_IDENTITY_MODE = 0;

    /** @var int Question format: plain text with optional image */
    public const QUESTIONFORMAT_PLAIN = 0;

    /** @var int Question format: rich text editor */
    public const QUESTIONFORMAT_RICHTEXT = 1;

    /** @var int Maximum length for plain text questions */
    public const QUESTIONTEXT_MAXLENGTH = 300;

    /** @var string File area for question images */
    public const FILEAREA_QUESTION_IMAGE = 'questionimage';

    /** @var string File area for participant avatars */
    public const FILEAREA_AVATAR = 'avatar';

    /** @var string File area for dynamically generated QR codes */
    public const FILEAREA_QRCODE = 'qrcode';

    // Round stages.
    /** @var string Round stage: preparation (before round starts) */
    public const STAGE_PREPARATION = 'preparation';

    /** @var string Round stage: lobby (participants joining) */
    public const STAGE_LOBBY = 'lobby';

    /** @var string Round stage: question preview */
    public const STAGE_QUESTION_PREVIEW = 'preview';

    /** @var string Round stage: question (participants answering) */
    public const STAGE_QUESTION = 'question';

    /** @var string Round stage: question results display */
    public const STAGE_QUESTION_RESULTS = 'results';

    /** @var string Round stage: leaders (leaderboard display) */
    public const STAGE_LEADERS = 'leaders';

    /** @var string Round stage: revision (review after round) */
    public const STAGE_REVISION = 'revision';

    /** @var string Round stage: archived (round completed and archived) */
    public const STAGE_ARCHIVED = 'archived';

    /** @var string Result of an answer: correct */
    public const RESULT_CORRECT = 'correct';

    /** @var string Result of an answer: partially correct */
    public const RESULT_PARTIAL = 'partial';

    /** @var string Result of an answer: incorrect */
    public const RESULT_INCORRECT = 'incorrect';

    /** @var string Result of an answer to a question that has no correct answer: the answer was received */
    public const RESULT_RECEIVED = 'received';

    /** @var array Fields in the table kahoodle_question_versions, except for primary/foreign keys, version, time stamps */
    public const FIELDS_QUESTION_VERSION = [
        'questiontext',
        'questionconfig',
        'displayoptions',
    ];

    /**
     * @var array Fields in the table kahoodle_round_questions, except for primary/foreign keys, sortorder, time stamps
     *     and displaystate, which the question type saves when the round starts
     */
    public const FIELDS_ROUND_QUESTION = [
        'questionpreviewduration',
        'questionduration',
        'questionresultsduration',
        'maxpoints',
        'minpoints',
    ];

    /** @var int Maximum length of participant display name */
    public const DISPLAYNAME_MAXLENGTH = 20;

    /** @var int Maximum number of avatar candidates that can be requested */
    public const MAX_AVATAR_CANDIDATES = 40;

    /** @var int Minimum number of avatars in pool required to allow avatar change */
    public const MIN_AVATARS_FOR_CHANGE = 10;

    /** @var array Symbols used for multichoice options */
    public const MULTICHOICE_SYMBOLS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

    // Lobby participant display size thresholds.
    /** @var int Maximum participant count for XL lobby size */
    public const LOBBYSIZE_XL_MAX = 5;
    /** @var int Maximum participant count for L lobby size */
    public const LOBBYSIZE_L_MAX = 15;
    /** @var int Maximum participant count for M lobby size */
    public const LOBBYSIZE_M_MAX = 30;
}
