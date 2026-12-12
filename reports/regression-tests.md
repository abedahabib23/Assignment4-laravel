# Regression tests

Framework: PHPUnit 11.5 (no Pest). Database: in-memory SQLite, asserted per test by `Tests\TestCase::setUp()`
(which also forces the `null` broadcaster and requires the `array` mailer). Data: synthetic, deterministic
(`tests/Concerns/CreatesTestData.php`).

**Result of the final run:** 75 tests, 292 assertions, 0 failures (2 pre-existing example tests + 73 new).
Run in default and reverse order with identical results.

"Before" = the test run against the original code of that issue (recorded before the fix).
"After" = the final full-suite run.

## F01 - `tests/Feature/TaskStatisticsTest.php` (8 tests: 6 failed before, 2 passed)

| Test | Expected | Before | After | Status |
|---|---|---|---|---|
| `test_mixed_completed_and_pending_tasks_are_counted_correctly` | 10 total, 4 completed, 6 pending, 40% | FAIL (pending 0) | PASS | PASS |
| `test_all_completed_tasks` | 5 / 5 / 0 / 100% | PASS (by coincidence) | PASS | PASS |
| `test_all_pending_tasks` | 5 / 0 / 5 / 0% | FAIL (pending 0) | PASS | PASS |
| `test_empty_dataset_returns_zeroes_without_division_error` | all 0 | PASS | PASS | PASS |
| `test_teacher_statistics_only_include_own_tasks` | 3 / 1 / 2 / 33% | FAIL (pending 0) | PASS | PASS |
| `test_admin_statistics_include_all_tasks` | 8 / 3 / 5 / 38% | FAIL (pending 0) | PASS | PASS |
| `test_statistics_ignore_list_filters_and_soft_deleted_tasks` | 5 / 2 / 3 / 40% with filters and a soft-deleted task | FAIL (pending 0) | PASS | PASS |
| `test_statistics_use_a_single_aggregate_query` | at most 2 aggregate statements on `tasks` | FAIL (4) | PASS | PASS |

## F02 - `tests/Feature/Api/TaskCreateResponseTest.php` (3 tests: 3 failed before)

| Test | Expected | Before | After | Status |
|---|---|---|---|---|
| `test_creating_a_task_returns_201_with_the_expected_json` | 201, keys `id,title,tags`, tag names | FAIL (200, empty body) | PASS | PASS |
| `test_the_task_is_persisted_exactly_once_for_the_authenticated_user` | 1 row, correct owner, tag pivot row, event once | FAIL (status 200) | PASS | PASS |
| `test_task_without_tags_is_created_with_an_empty_tag_list` | 201, `tags: []` | FAIL (200) | PASS | PASS |

## F03 - `tests/Feature/TaskEagerLoadingTest.php` (10 tests: 1 failed before; the other 9 are contract guards that passed before and after)

| Test | Expected | Before | After | Status |
|---|---|---|---|---|
| `test_plain_task_queries_do_not_load_relations` | 1 statement, relations not loaded | FAIL (3 statements) | PASS | PASS |
| `test_relations_are_still_available_on_demand` | `with(['tags','notes'])` works | PASS | PASS | PASS |
| `test_web_task_index_shows_tags_without_n_plus_one` | tags rendered; same query count for 2 and 10 rows | PASS | PASS | PASS |
| `test_web_task_detail_page_shows_tags_and_notes` | tag and note visible | PASS | PASS | PASS |
| `test_web_edit_page_preselects_the_task_tags` | tags preselected | PASS | PASS | PASS |
| `test_api_task_list_keeps_its_contract_and_does_not_grow_with_rows` | exact key list, counts, nested arrays; constant query count | PASS | PASS | PASS |
| `test_api_task_show_and_update_keep_notes_and_tags` | tags and notes in both responses | PASS | PASS | PASS |
| `test_api_restore_response_keeps_notes_and_tags` | resource includes notes and tags | PASS | PASS | PASS |
| `test_api_notes_list_keeps_task_with_tags_and_notes` | embedded task has tags and notes | PASS | PASS | PASS |
| `test_admin_dashboard_tag_chart_still_works_without_n_plus_one` | top tags correct; constant query count | PASS | PASS | PASS |

## F04 - `tests/Feature/CustomerDashboardTest.php` (6 tests: 1 failed before; the rest are characterization tests of the original output)

| Test | Expected | Before | After | Status |
|---|---|---|---|---|
| `test_statistics_are_correct_and_scoped_to_the_user` | 7 / 3 / 4 / 43%, overdue 0, chart data, other users and deleted tasks excluded | PASS | PASS | PASS |
| `test_empty_dataset` | zeros, empty collections | PASS | PASS | PASS |
| `test_recent_activity_contains_the_five_most_recently_updated_own_tasks` | own 8..own 4 in order, foreign task excluded | PASS | PASS | PASS |
| `test_only_five_models_are_hydrated_for_a_large_dataset` | 150 tasks counted, at most 5 `Task`, 0 notes, 0 tags hydrated | FAIL (150 hydrated) | PASS | PASS |
| `test_query_count_does_not_depend_on_the_number_of_tasks` | same count for 5 and 65 tasks | PASS | PASS | PASS |
| `test_assigned_tasks_are_still_listed` | assigned task shown | PASS | PASS | PASS |

## F05 - `tests/Feature/ForeignKeyIndexesTest.php` (10) and `ForeignKeyIndexesMigrationTest.php` (1): 10 of 11 failed before

| Test | Expected | Before | After | Status |
|---|---|---|---|---|
| `test_lookup_uses_an_index_instead_of_scanning_the_table` x9 (tasks.user_id, notes.task_id, task_user x2, role_user x2, permission_role x2, tag_task.tag_id) | plan contains `SEARCH <table> USING`, no `SCAN <table>` | FAIL x9 (`SCAN`) | PASS x9 | PASS |
| `test_no_duplicate_indexes_are_declared` | no two indexes with the same column list | PASS | PASS | PASS |
| `test_migration_rolls_back_and_applies_again` | 6 sampled indexes present, gone after `migrate:rollback --step=1`, back after `migrate` | FAIL (index missing) | PASS | PASS |

## F06 - `tests/Feature/AdminDashboardTest.php` (8 tests: 1 failed before; 7 characterization tests whose expected values were derived by hand and also passed on the original code)

| Test | Expected | Before | After | Status |
|---|---|---|---|---|
| `test_statistics_for_the_reference_dataset` | 5 / 3 / 2 / 60%, completed today 2, overdue 0, average -1, priority zeros, medium bucket 60 | PASS | PASS | PASS |
| `test_timeline_has_30_points_with_correct_dates_and_counts` | 30 points `May 17`..`Jun 15`, counts 1/1/2, window and scope respected | PASS | PASS | PASS |
| `test_top_tags_are_ordered_by_usage_then_first_use` | `t1:3, t2:2, t3:1, t4:1` in that order | PASS | PASS | PASS |
| `test_only_ten_top_tags_are_returned` | 10 entries from 12 tags | PASS | PASS | PASS |
| `test_average_completion_time_rounds_half_away_from_zero` | -2.5 rounds to -3 (existing behaviour) | PASS | PASS | PASS |
| `test_empty_dataset` | zeros, 30 empty timeline points, no tags | PASS | PASS | PASS |
| `test_non_admin_users_are_still_forbidden` | customer and teacher get 403 | PASS | PASS | PASS |
| `test_no_task_models_are_hydrated_and_queries_do_not_grow_with_rows` | 0 `Task`/`Tag` models, same query count for 5 and 125 tasks, at most 6 statements | FAIL (125 `Task` hydrated) | PASS | PASS |

## F07 - `tests/Feature/Api/TaskTagFilterTest.php` (14 tests: 13 failed before, only the array form passed)

| Test | Expected | Before | After | Status |
|---|---|---|---|---|
| `test_single_tag` | `?tags=ID` returns A, C | FAIL (500 TypeError) | PASS | PASS |
| `test_multiple_comma_separated_tags_match_any_of_them` | `?tags=1,2` returns A, B, C | FAIL (500) | PASS | PASS |
| `test_comma_separated_tags_tolerate_spaces_and_empty_items` | `?tags=1, 2,` works | FAIL (500) | PASS | PASS |
| `test_array_form_still_works` | `tags[]=` form unchanged | PASS | PASS | PASS |
| `test_empty_or_missing_filter_returns_everything` | no param, `?tags=`, `?tags[]=`, `?tags=,` return all 4 | FAIL | PASS | PASS |
| `test_tag_without_matching_tasks_returns_an_empty_list` | 200 and empty list | FAIL (500) | PASS | PASS |
| `test_filter_combines_with_other_filters` | tags and search combine | FAIL (500) | PASS | PASS |
| `test_invalid_filter_returns_422_not_500` x7 (letters, mixed, zero, negative, decimal, array with text, nested array) | 422 with `tags.N` error | FAIL x7 (500) | PASS x7 | PASS |

## F08 - `tests/Feature/Api/TaskTitleValidationTest.php` (13 tests: 1 failed before)

| Test | Expected | Before | After | Status |
|---|---|---|---|---|
| `test_creating_a_task_with_an_invalid_title_returns_422_and_stores_nothing` x7: missing | 422, no row | FAIL (500 NOT NULL) | PASS | PASS |
| same, x6: empty string, null, whitespace only, array, integer, 256 characters | 422, no row | PASS (already 422) | PASS | PASS |
| `test_valid_task_creation_still_works` | 201 | PASS | PASS | PASS |
| `test_title_of_exactly_255_characters_is_accepted` | 201 | PASS | PASS | PASS |
| `test_partial_update_without_a_title_keeps_the_existing_title` | PUT/PATCH without title keeps it | PASS | PASS | PASS |
| `test_update_can_still_change_the_title` | title renamed | PASS | PASS | PASS |
| `test_update_with_a_blank_title_is_rejected_instead_of_failing_in_the_database` x2 (empty, null) | 422, row unchanged | PASS | PASS | PASS |

## Pre-existing tests

`Tests\Unit\ExampleTest` and `Tests\Feature\ExampleTest` (unchanged): PASS before and after.
