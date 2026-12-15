@mod @mod_kahoodle @javascript
Feature: Facilitator game control
  As a teacher
  I can start, control, and finish a Kahoodle game

  Background:
    Given the following config values are set as admin:
      | requesttimeout | 2 | realtimeplugin_phppoll |
      | hide_podium    | 1 | mod_kahoodle           |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Terry     | Teacher  | teacher1@example.com |
      | student1 | Sam       | Student  | student1@example.com |
      | student2 | Alex      | Student  | student2@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "activities" exist:
      | activity | name          | course | idnumber  |
      | kahoodle | Test Kahoodle | C1     | kahoodle1 |
    And the following "mod_kahoodle > questions" exist:
      | kahoodle      | questiontext                   | questionconfig         | attachimage |
      | Test Kahoodle | What is the capital of France? | London\n*Paris\nBerlin | 1           |
      | Test Kahoodle | What is 2 + 2?                 | 3\n*4\n5               |             |

  Scenario: Teacher sees preparation controls on landing page
    When I log in as "teacher1"
    And I am on the "Test Kahoodle" "kahoodle activity" page
    Then I should see "Allow participants to join"
    And I should see "Manage questions"

  Scenario: Teacher starts game and sees lobby in overlay
    When I log in as "teacher1"
    And I am on the "Test Kahoodle" "kahoodle activity" page
    And I follow "Allow participants to join"
    And I wait until ".mod_kahoodle-overlay" "css_element" exists
    # Lobby overlay shows quiz title in header and QR code for joining.
    Then I should see "Test Kahoodle" in the ".mod_kahoodle-game-title" "css_element"
    And "[data-stage='lobby']" "css_element" should exist
    And ".mod_kahoodle-qr-code" "css_element" should exist
    # Participants join and their names appear in the lobby.
    When "student1" joins the kahoodle "Test Kahoodle"
    Then I should see "Sam Student" in the ".mod_kahoodle-participants-list" "css_element"
    When "student2" joins the kahoodle "Test Kahoodle"
    Then I should see "Alex Student" in the ".mod_kahoodle-participants-list" "css_element"
    # Make sure all php polling requests are finished before the end of the test
    When the kahoodle "Test Kahoodle" round stage is "archived"
    And I wait until "The activity has finished." "text" exists

  Scenario: Teacher starts game and sees lobby for many participants
    And the following "activities" exist:
      | activity | name         | course | idnumber  | identitymode |
      | kahoodle | Big Kahoodle | C1     | kahoodle2 | 3            |
    And the following "mod_kahoodle > questions" exist:
      | kahoodle     | questiontext                   | questionconfig         | attachimage |
      | Big Kahoodle | What is the capital of France? | London\n*Paris\nBerlin | 1           |
      | Big Kahoodle | What is 2 + 2?                 | 3\n*4\n5               |             |
    When I log in as "teacher1"
    And I am on the "Big Kahoodle" "kahoodle activity" page
    And I follow "Allow participants to join"
    And I wait until ".mod_kahoodle-overlay" "css_element" exists
    # Lobby overlay shows quiz title in header and QR code for joining.
    Then I should see "Big Kahoodle" in the ".mod_kahoodle-game-title" "css_element"
    And "[data-stage='lobby']" "css_element" should exist
    And ".mod_kahoodle-qr-code" "css_element" should exist
    # Initially 0 participants — lobby size is XL.
    Then ".mod_kahoodle-lobby-size-xl" "css_element" should exist
    # Add participants 1-5 — still XL.
    When "student1" joins the kahoodle "Big Kahoodle" as "Player01"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player02"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player03"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player04"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player05"
    Then ".mod_kahoodle-lobby-size-xl" "css_element" should exist
    # 6th participant crosses into L.
    When "student1" joins the kahoodle "Big Kahoodle" as "Player06"
    Then ".mod_kahoodle-lobby-size-l" "css_element" should exist
    # Add participants 7-15 — still L.
    When "student1" joins the kahoodle "Big Kahoodle" as "Player07"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player08"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player09"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player10"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player11"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player12"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player13"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player14"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player15"
    Then ".mod_kahoodle-lobby-size-l" "css_element" should exist
    # 16th participant crosses into M.
    When "student1" joins the kahoodle "Big Kahoodle" as "Player16"
    Then ".mod_kahoodle-lobby-size-m" "css_element" should exist
    # Add participants 17-30 — still M.
    When "student1" joins the kahoodle "Big Kahoodle" as "Player17"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player18"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player19"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player20"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player21"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player22"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player23"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player24"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player25"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player26"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player27"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player28"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player29"
    And "student1" joins the kahoodle "Big Kahoodle" as "Player30"
    Then ".mod_kahoodle-lobby-size-m" "css_element" should exist
    # 31st participant crosses into S.
    When "student1" joins the kahoodle "Big Kahoodle" as "Player31"
    Then ".mod_kahoodle-lobby-size-s" "css_element" should exist
    # Make sure all php polling requests are finished before the end of the test.
    When the kahoodle "Big Kahoodle" round stage is "archived"
    And I wait until "The activity has finished." "text" exists

  Scenario: Teacher advances through question 1 stages using next button
    Given the kahoodle "Test Kahoodle" round stage is "lobby"
    And the following "mod_kahoodle > participants" exist:
      | kahoodle      | user     | displayname |
      | Test Kahoodle | student1 | Sam         |
      | Test Kahoodle | student2 | Alex        |
    And the following "mod_kahoodle > responses" exist:
      | kahoodle      | user     | question | response | iscorrect | points |
      | Test Kahoodle | student1 | 1        | 2        | 1         | 900    |
      | Test Kahoodle | student2 | 1        | 1        | 0         | 0      |
    And I log in as "teacher1"
    And I am on the "Test Kahoodle" "kahoodle activity" page
    And I wait until ".mod_kahoodle-overlay" "css_element" exists
    # Lobby stage: see participants who joined.
    Then I should see "Sam" in the ".mod_kahoodle-overlay [data-stage='lobby']" "css_element"
    And I should see "Alex" in the ".mod_kahoodle-overlay [data-stage='lobby']" "css_element"
    # Advance to question preview: shows question text but no image.
    When I click on "[data-action='next']" "css_element"
    And I wait until ".mod_kahoodle-overlay [data-stage='preview']" "css_element" exists
    Then I should see "What is the capital of France?" in the ".mod_kahoodle-overlay [data-stage='preview']" "css_element"
    And I should see "1 of 2" in the ".mod_kahoodle-overlay" "css_element"
    And ".mod_kahoodle-image-container" "css_element" should not exist
    # Advance to question: shows question text, image, and answer options.
    When I click on "[data-action='next']" "css_element"
    And I wait until ".mod_kahoodle-overlay [data-stage='question']" "css_element" exists
    Then I should see "What is the capital of France?" in the ".mod_kahoodle-overlay [data-stage='question']" "css_element"
    And ".mod_kahoodle-image-container img" "css_element" should exist
    And I should see "London" in the ".mod_kahoodle-overlay [data-stage='question']" "css_element"
    And I should see "Paris" in the ".mod_kahoodle-overlay [data-stage='question']" "css_element"
    And I should see "Berlin" in the ".mod_kahoodle-overlay [data-stage='question']" "css_element"
    # Advance to question results with correct answer marked.
    When I click on "[data-action='next']" "css_element"
    And I wait until ".mod_kahoodle-overlay [data-stage='results']" "css_element" exists
    Then I should see "Paris" in the ".mod_kahoodle-overlay [data-stage='results'] .mod_kahoodle-option-correct" "css_element"
    # Advance to leaders with leaderboard: Sam (900) ranked above Alex (0).
    When I click on "[data-action='next']" "css_element"
    And I wait until ".mod_kahoodle-overlay [data-stage='leaders']" "css_element" exists
    Then I should see "Leaderboard" in the ".mod_kahoodle-overlay [data-stage='leaders']" "css_element"
    And I should see "Sam" in the ".mod_kahoodle-overlay [data-stage='leaders'] .mod_kahoodle-leaderboard-row:nth-child(1)" "css_element"
    And I should see "900" in the ".mod_kahoodle-overlay [data-stage='leaders'] .mod_kahoodle-leaderboard-row:nth-child(1)" "css_element"
    And I should see "Alex" in the ".mod_kahoodle-overlay [data-stage='leaders'] .mod_kahoodle-leaderboard-row:nth-child(2)" "css_element"
    And I should see "0" in the ".mod_kahoodle-overlay [data-stage='leaders'] .mod_kahoodle-leaderboard-row:nth-child(2)" "css_element"
    # Make sure all php polling requests are finished before the end of the test
    When the kahoodle "Test Kahoodle" round stage is "archived"
    And I wait until "The activity has finished." "text" exists

  Scenario: Teacher sees question 2 content after advancing with behat step
    Given the kahoodle "Test Kahoodle" round stage is "lobby"
    And the following "mod_kahoodle > participants" exist:
      | kahoodle      | user     | displayname |
      | Test Kahoodle | student1 | Sam         |
      | Test Kahoodle | student2 | Alex        |
    And the following "mod_kahoodle > responses" exist:
      | kahoodle      | user     | question | response | iscorrect | points |
      | Test Kahoodle | student1 | 1        | 2        | 1         | 900    |
      | Test Kahoodle | student2 | 1        | 1        | 0         | 0      |
      | Test Kahoodle | student1 | 2        | 2        | 1         | 850    |
      | Test Kahoodle | student2 | 2        | 1        | 0         | 0      |
    And the kahoodle "Test Kahoodle" round stage is "preview-2"
    When I log in as "teacher1"
    And I am on the "Test Kahoodle" "kahoodle activity" page
    And I wait until ".mod_kahoodle-overlay [data-stage='preview']" "css_element" exists
    Then I should see "What is 2 + 2?" in the ".mod_kahoodle-overlay [data-stage='preview']" "css_element"
    And I should see "2 of 2" in the ".mod_kahoodle-overlay" "css_element"
    # Make sure all php polling requests are finished before the end of the test
    When the kahoodle "Test Kahoodle" round stage is "archived"
    And I wait until "The activity has finished." "text" exists

  Scenario: Teacher sees how many participants have answered the question
    Given the following "activities" exist:
      | activity | name          | course | idnumber  | questionduration | showanswercount |
      | kahoodle | Slow Kahoodle | C1     | kahoodle2 | 120              | 1               |
    And the following "mod_kahoodle > questions" exist:
      | kahoodle      | questiontext                   | questionconfig         |
      | Slow Kahoodle | What is the capital of France? | London\n*Paris\nBerlin |
    And the kahoodle "Slow Kahoodle" round stage is "lobby"
    And "student1" joins the kahoodle "Slow Kahoodle"
    And "student2" joins the kahoodle "Slow Kahoodle"
    And the kahoodle "Slow Kahoodle" round stage is "question-1"
    When I log in as "teacher1"
    And I am on the "Slow Kahoodle" "kahoodle activity" page
    And I wait until ".mod_kahoodle-overlay [data-stage='question']" "css_element" exists
    Then I should see "0/2 answered" in the ".mod_kahoodle-overlay" "css_element"
    # The counter updates as answers arrive.
    When "student1" answers "2" in the kahoodle "Slow Kahoodle"
    Then I should see "1/2 answered" in the ".mod_kahoodle-overlay" "css_element"
    # The page shows the same count after a reload.
    When I reload the page
    And I wait until ".mod_kahoodle-overlay [data-stage='question']" "css_element" exists
    Then I should see "1/2 answered" in the ".mod_kahoodle-overlay" "css_element"
    When "student2" answers "1" in the kahoodle "Slow Kahoodle"
    Then I should see "2/2 answered" in the ".mod_kahoodle-overlay" "css_element"
    # The results stage does not show the counter.
    When I click on "[data-action='next']" "css_element"
    And I wait until ".mod_kahoodle-overlay [data-stage='results']" "css_element" exists
    Then I should not see "2/2 answered"
    # Make sure all php polling requests are finished before the end of the test
    When the kahoodle "Slow Kahoodle" round stage is "archived"
    And I wait until "The activity has finished." "text" exists

  Scenario: Game moves on when everyone has answered unless the teacher has paused it
    Given the following "activities" exist:
      | activity | name          | course | idnumber  | questionduration | showanswercount | autoadvance |
      | kahoodle | Auto Kahoodle | C1     | kahoodle2 | 120              | 0               | 1           |
    And the following "mod_kahoodle > questions" exist:
      | kahoodle      | questiontext                   | questionconfig         |
      | Auto Kahoodle | What is the capital of France? | London\n*Paris\nBerlin |
      | Auto Kahoodle | What is 2 + 2?                 | 3\n*4\n5               |
    And the kahoodle "Auto Kahoodle" round stage is "lobby"
    And "student1" joins the kahoodle "Auto Kahoodle"
    And "student2" joins the kahoodle "Auto Kahoodle"
    And the kahoodle "Auto Kahoodle" round stage is "question-1"
    When I log in as "teacher1"
    And I am on the "Auto Kahoodle" "kahoodle activity" page
    And I wait until ".mod_kahoodle-overlay [data-stage='question']" "css_element" exists
    # The activity does not show the answer count.
    Then ".mod_kahoodle-answer-progress" "css_element" should not exist
    # While the teacher has paused the game it does not move on.
    When I click on "[data-action='pause']" "css_element"
    And "student1" answers "2" in the kahoodle "Auto Kahoodle"
    And "student2" answers "1" in the kahoodle "Auto Kahoodle"
    And I wait "2" seconds
    Then ".mod_kahoodle-overlay [data-stage='question']" "css_element" should exist
    # In the next question the game moves on once the last participant has answered.
    When the kahoodle "Auto Kahoodle" round stage is "question-2"
    Then I should see "What is 2 + 2?" in the ".mod_kahoodle-overlay [data-stage='question']" "css_element"
    When "student1" answers "2" in the kahoodle "Auto Kahoodle"
    And I wait "2" seconds
    Then ".mod_kahoodle-overlay [data-stage='question']" "css_element" should exist
    When "student2" answers "1" in the kahoodle "Auto Kahoodle"
    Then I wait until ".mod_kahoodle-overlay [data-stage='results']" "css_element" exists
    # Make sure all php polling requests are finished before the end of the test
    When the kahoodle "Auto Kahoodle" round stage is "archived"
    And I wait until "The activity has finished." "text" exists

  Scenario: Teacher sees revision stage with leaderboard and finish button
    Given the kahoodle "Test Kahoodle" round stage is "lobby"
    And the following "mod_kahoodle > participants" exist:
      | kahoodle      | user     | displayname |
      | Test Kahoodle | student1 | Sam         |
      | Test Kahoodle | student2 | Alex        |
    And the following "mod_kahoodle > responses" exist:
      | kahoodle      | user     | question | response | iscorrect | points |
      | Test Kahoodle | student1 | 1        | 2        | 1         | 900    |
      | Test Kahoodle | student2 | 1        | 1        | 0         | 0      |
    And the kahoodle "Test Kahoodle" round stage is "revision"
    When I log in as "teacher1"
    And I am on the "Test Kahoodle" "kahoodle activity" page
    And I wait until ".mod_kahoodle-overlay [data-stage='revision']" "css_element" exists
    # Podium is hidden via hide_podium config, so the leaderboard is shown directly.
    Then I should see "Sam" in the ".mod_kahoodle-overlay [data-stage='revision'] .mod_kahoodle-leaderboard-row:nth-child(1)" "css_element"
    And I should see "900" in the ".mod_kahoodle-overlay [data-stage='revision'] .mod_kahoodle-leaderboard-row:nth-child(1)" "css_element"
    And I should see "Alex" in the ".mod_kahoodle-overlay [data-stage='revision'] .mod_kahoodle-leaderboard-row:nth-child(2)" "css_element"
    And I should see "Finish activity" in the ".mod_kahoodle-overlay" "css_element"
    # Make sure all php polling requests are finished before the end of the test
    When the kahoodle "Test Kahoodle" round stage is "archived"
    And I wait until "The activity has finished." "text" exists

  Scenario: Teacher finishes game from landing page
    Given the kahoodle "Test Kahoodle" round stage is "lobby"
    When I log in as "teacher1"
    And I am on the "Test Kahoodle" "kahoodle activity" page
    And I wait until ".mod_kahoodle-overlay" "css_element" exists
    # Close the facilitator overlay to return to the landing page.
    And I click on "[data-action='close']" "css_element"
    And I click on "End round for everyone" "button"
    And I click on "Yes" "button" in the "Finish activity" "dialogue"
    Then I should see "The activity has finished."
    And I should see "View results"
    And I should see "Prepare new round"

  Scenario: Teacher creates new round from archived state
    Given the kahoodle "Test Kahoodle" round stage is "lobby"
    Given the kahoodle "Test Kahoodle" round stage is "archived"
    When I log in as "teacher1"
    And I am on the "Test Kahoodle" "kahoodle activity" page
    Then I should see "The activity has finished."
    When I follow "Prepare new round"
    Then I should see "Allow participants to join"
    And I should see "Manage questions"

  Scenario: Teacher sees auto advance and can pause and resume
    # Create a separate activity with a short preview duration for timing tests.
    Given the following "activities" exist:
      | activity | name          | course | idnumber  | questionpreviewduration |
      | kahoodle | Fast Kahoodle | C1     | kahoodle2 | 3                       |
    And the following "mod_kahoodle > questions" exist:
      | kahoodle      | questiontext           | questionconfig    |
      | Fast Kahoodle | Which colour is warm?  | *Red\nBlue\nGreen |
      | Fast Kahoodle | Which animal says moo? | Dog\n*Cow         |
    And the kahoodle "Fast Kahoodle" round stage is "lobby"
    And the following "mod_kahoodle > participants" exist:
      | kahoodle      | user     | displayname |
      | Fast Kahoodle | student1 | Sam         |
    And the following "mod_kahoodle > responses" exist:
      | kahoodle      | user     | question | response | iscorrect | points |
      | Fast Kahoodle | student1 | 1        | 1        | 1         | 900    |
    And I log in as "teacher1"
    And I am on the "Fast Kahoodle" "kahoodle activity" page
    And I wait until ".mod_kahoodle-overlay [data-stage='lobby']" "css_element" exists
    # Advance to preview-1 and verify we are on the preview stage.
    When I click on "[data-action='next']" "css_element"
    And I wait until ".mod_kahoodle-overlay [data-stage='preview']" "css_element" exists
    Then "[data-stage='question']" "css_element" should not exist
    # Wait for auto-advance (preview duration is 3s, wait 5s for buffer).
    When I wait "5" seconds
    Then "[data-stage='preview']" "css_element" should not exist
    Then "[data-stage='question']" "css_element" should exist
    # Advance to preview-2 and pause before auto-advance triggers.
    When the kahoodle "Fast Kahoodle" round stage is "preview-2"
    And I wait until "[data-stage='preview']" "css_element" exists
    Then "[data-stage='question']" "css_element" should not exist
    And I click on "[data-action='pause']" "css_element"
    # After 5 seconds, should still be on preview (paused).
    And I wait "5" seconds
    Then "[data-stage='preview']" "css_element" should exist
    Then "[data-stage='question']" "css_element" should not exist
    # Resume and wait for auto-advance to question stage.
    When I click on "[data-action='resume']" "css_element"
    And I wait "5" seconds
    Then "[data-stage='preview']" "css_element" should not exist
    Then "[data-stage='question']" "css_element" should exist
    # Make sure all php polling requests are finished before the end of the test
    When the kahoodle "Fast Kahoodle" round stage is "archived"
    And I wait until "The activity has finished." "text" exists
