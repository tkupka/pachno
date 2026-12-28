<?php

use pachno\core\entities\DatatypeBase;

$headers = array(__("Project"), __("Issue type"), __("Issue number"), __("Issue title"), __("Description"), __("Reproduction steps"), __("Posted by"), __("Assigned to"), __("Status"), __('Category'), __('Priority'), __('Reproducability'), __('Severity'), __("Resolution"), __('Targetted for'), __("Posted at"), __("Last updated"), __("Percentage complete"), __("Time estimated"), __("Time spent"), __("User pain"), __("Votes"));
    foreach ($custom_columns as $column) {
        $headers[] = __($column->getName());
    }

    foreach ($headers as $index => $header) {
        $sheet->setCellValue([$index + 1, 1], $header);
    }

    if ($search_object->getNumberOfIssues()) {
        $cc = 2;
        foreach ($search_object->getIssues() as $issue) {
            $temp = $issue->getAssignee();
            if ($temp instanceof pachno\core\entities\User && !($temp->isDeleted())) {
                $assignee = $temp->getBuddyname();
            } elseif ($temp instanceof pachno\core\entities\Team) {
                $assignee = $temp->getName();
            } else {
                $assignee = '-';
            }

            $temp = $issue->getPostedBy();
            if ($temp instanceof pachno\core\entities\User && !($temp->isDeleted())) {
                $posted_by = $temp->getBuddyname();
            } else {
                $posted_by = '-';
            }

            $temp = $issue->getStatus();
            if ($temp instanceof pachno\core\entities\Status) {
                $status = $temp->getName();
            } else {
                $status = '-';
            }

            $temp = $issue->getPriority();
            if ($temp instanceof pachno\core\entities\Priority) {
                $priority = $temp->getName();
            } else {
                $priority = '-';
            }

            $temp = $issue->getResolution();
            if ($temp instanceof pachno\core\entities\Resolution) {
                $resolution = $temp->getName();
            } else {
                $resolution = '-';
            }

            $temp = $issue->getCategory();
            if ($temp instanceof pachno\core\entities\Category) {
                $category = $temp->getName();
            } else {
                $category = '-';
            }

            $temp = $issue->getReproducability();
            if ($temp instanceof pachno\core\entities\Reproducability) {
                $reproducability = $temp->getName();
            } else {
                $reproducability = '-';
            }

            $temp = $issue->getSeverity();
            if ($temp instanceof pachno\core\entities\Severity) {
                $severity = $temp->getName();
            } else {
                $severity = '-';
            }

            $temp = $issue->getMilestone();
            if ($temp instanceof pachno\core\entities\Milestone) {
                $milestone = $temp->getName();
            } else {
                $milestone = '-';
            }

            unset($temp);

            $sheet->setCellValue([0 + 1, $cc], $issue->getProject()->getName());
            $sheet->setCellValue([1 + 1, $cc], $issue->getIssueType()->getName());
            $sheet->setCellValue([2 + 1, $cc], $issue->getFormattedIssueNo());
            $sheet->setCellValue([3 + 1, $cc], $issue->getRawTitle());
            $sheet->setCellValue([4 + 1, $cc], $issue->getDescription());
            $sheet->setCellValue([5 + 1, $cc], $issue->getReproductionSteps());
            $sheet->setCellValue([6 + 1, $cc], $posted_by);
            $sheet->setCellValue([7 + 1, $cc], $assignee);
            $sheet->setCellValue([8 + 1, $cc], $status);
            $sheet->setCellValue([9 + 1, $cc], $category);
            $sheet->setCellValue([10 + 1, $cc], $priority);
            $sheet->setCellValue([11 + 1, $cc], $reproducability);
            $sheet->setCellValue([12 + 1, $cc], $severity);
            $sheet->setCellValue([13 + 1, $cc], $resolution);
            $sheet->setCellValue([14 + 1, $cc], $milestone);
            $sheet->setCellValue([15 + 1, $cc], \pachno\core\framework\Context::getI18n()->formatTime($issue->getPosted(), 21));
            $sheet->setCellValue([16 + 1, $cc], \pachno\core\framework\Context::getI18n()->formatTime($issue->getLastUpdatedTime(), 21));
            $sheet->setCellValue([17 + 1, $cc], $issue->getPercentCompleted() . '%');
            $sheet->setCellValue([18 + 1, $cc], (!$issue->hasEstimatedTime()) ? '-' : \pachno\core\entities\Issue::getFormattedTime($issue->getEstimatedTime()));
            $sheet->setCellValue([19 + 1, $cc], (!$issue->hasSpentTime()) ? '-' : \pachno\core\entities\Issue::getFormattedTime($issue->getSpentTime(true, true)));
            $sheet->setCellValue([20 + 1, $cc], $issue->getUserpain());
            $sheet->setCellValue([21 + 1, $cc], $issue->getVotes());
            $start_column = 22;
            foreach ($custom_columns as $column) {
                $value = $issue->getCustomField($column->getKey());
                switch ($column->getType()) {
                    case DatatypeBase::DATE_PICKER:
                        $value = strtotime($value) !== false ? \pachno\core\framework\Context::getI18n()->formatTime($value, 20) : '';
                        break;
                    case DatatypeBase::DROPDOWN_CHOICE_TEXT:
                    case DatatypeBase::RADIO_CHOICE:
                        $value = ($value instanceof \pachno\core\entities\CustomDatatypeOption) ? $value->getValue() : '';
                        break;
                    case DatatypeBase::CLIENT_CHOICE:
                    case DatatypeBase::COMPONENTS_CHOICE:
                    case DatatypeBase::EDITIONS_CHOICE:
                    case DatatypeBase::MILESTONE_CHOICE:
                    case DatatypeBase::RELEASES_CHOICE:
                    case DatatypeBase::STATUS_CHOICE:
                    case DatatypeBase::TEAM_CHOICE:
                    case DatatypeBase::USER_CHOICE:
                        $value = ($value instanceof \pachno\core\entities\common\Identifiable) ? $value->getName() : '';
                        break;
                    case DatatypeBase::DATETIME_PICKER:
                        $value = strtotime($value) !== false ? \pachno\core\framework\Context::getI18n()->formatTime($value, 25) : '';
                        break;
                    case DatatypeBase::INPUT_TEXT:
                    case DatatypeBase::INPUT_TEXTAREA_MAIN:
                    case DatatypeBase::INPUT_TEXTAREA_SMALL:
                    default:
                        break;
                }
                $sheet->setCellValue([$start_column + 1, $cc], $value);
                $start_column++;
            }

            $cc++;
        }
    }

    ob_end_clean();

    switch ($format) {
        case 'xlsx':
            $objWriter = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="issues.xlsx"');
            break;
        case 'ods':
        default:
            $objWriter = new \PhpOffice\PhpSpreadsheet\Writer\Ods($spreadsheet);
            header('Content-Type: application/vnd.oasis.opendocument.spreadsheet');
            header('Content-Disposition: attachment;filename="issues.ods"');
    }

    header('Cache-Control: max-age=0');

    $objWriter->save('php://output');
    exit();
