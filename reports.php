<?php
require_once 'config.php';
require_once 'auth.php';

$auth = new Auth();
$user = $auth->isAuthenticated();

if (!$user) {
    header('Location: login.php');
    exit;
}

$db = new Database();

// Get parameters
$period = isset($_GET['period']) ? $_GET['period'] : 'daily';
$format = isset($_GET['format']) ? $_GET['format'] : 'excel';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Determine date range based on period
switch ($period) {
    case 'daily':
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
        break;
    case 'weekly':
        $start_date = date('Y-m-d', strtotime('monday this week'));
        $end_date = date('Y-m-d', strtotime('sunday this week'));
        break;
    case 'custom':
        // Use provided dates
        break;
    default:
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
}

// Get trip data
$db->query("SELECT 
    d.name as driver_name,
    t.destination,
    t.time_out,
    t.time_in,
    t.notes,
    CASE 
        WHEN t.time_in IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, t.time_out, t.time_in)
        ELSE NULL 
    END as duration_minutes
FROM trips t
JOIN drivers d ON t.driver_id = d.id
WHERE DATE(t.time_out) BETWEEN :start_date AND :end_date
ORDER BY t.time_out DESC");

$db->bind(':start_date', $start_date);
$db->bind(':end_date', $end_date);
$trips = $db->resultset();

// Generate report based on format
if ($format === 'excel') {
    generateExcelReport($trips, $start_date, $end_date, $period);
} else {
    generatePDFReport($trips, $start_date, $end_date, $period);
}

function generateExcelReport($trips, $start_date, $end_date, $period) {
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="driver_report_' . $period . '_' . date('Y-m-d') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
    echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>';
    echo '<body>';
    
    echo '<table border="1">';
    echo '<tr style="background-color: #2563eb; color: white; font-weight: bold;">';
    echo '<td colspan="7" style="text-align: center; font-size: 16px; padding: 10px;">Driver Tracking Report</td>';
    echo '</tr>';
    echo '<tr style="background-color: #f8fafc;">';
    echo '<td colspan="7" style="text-align: center; padding: 5px;">Period: ' . formatDate($start_date) . ' to ' . formatDate($end_date) . '</td>';
    echo '</tr>';
    echo '<tr style="background-color: #64748b; color: white; font-weight: bold;">';
    echo '<td>Driver</td>';
    echo '<td>Destination</td>';
    echo '<td>Time Out</td>';
    echo '<td>Time In</td>';
    echo '<td>Duration (Hours)</td>';
    echo '<td>Status</td>';
    echo '<td>Notes</td>';
    echo '</tr>';
    
    $totalTrips = 0;
    $completedTrips = 0;
    $totalDuration = 0;
    
    foreach ($trips as $trip) {
        $totalTrips++;
        $status = $trip['time_in'] ? 'Completed' : 'In Progress';
        if ($trip['time_in']) {
            $completedTrips++;
            $totalDuration += isset($trip['duration_minutes']) ? $trip['duration_minutes'] : 0;
        }
        
        $duration = '';
        if ($trip['duration_minutes']) {
            $hours = floor($trip['duration_minutes'] / 60);
            $minutes = $trip['duration_minutes'] % 60;
            $duration = $hours . 'h ' . $minutes . 'm';
        }
        
        echo '<tr>';
        echo '<td>' . htmlspecialchars($trip['driver_name']) . '</td>';
        echo '<td>' . htmlspecialchars($trip['destination']) . '</td>';
        echo '<td>' . formatDateTime($trip['time_out']) . '</td>';
        echo '<td>' . ($trip['time_in'] ? formatDateTime($trip['time_in']) : 'Still Out') . '</td>';
        echo '<td>' . $duration . '</td>';
        echo '<td>' . $status . '</td>';
        echo '<td>' . htmlspecialchars(isset($trip['notes']) ? $trip['notes'] : '') . '</td>';
        echo '</tr>';
    }
    
    // Summary row
    echo '<tr style="background-color: #f8fafc; font-weight: bold;">';
    echo '<td colspan="7" style="text-align: center; padding: 10px;">SUMMARY</td>';
    echo '</tr>';
    echo '<tr>';
    echo '<td><strong>Total Trips:</strong></td>';
    echo '<td>' . $totalTrips . '</td>';
    echo '<td><strong>Completed:</strong></td>';
    echo '<td>' . $completedTrips . '</td>';
    echo '<td><strong>In Progress:</strong></td>';
    echo '<td>' . ($totalTrips - $completedTrips) . '</td>';
    echo '<td><strong>Total Duration:</strong></td>';
    echo '</tr>';
    echo '<tr>';
    echo '<td colspan="6"></td>';
    echo '<td>' . floor($totalDuration / 60) . 'h ' . ($totalDuration % 60) . 'm</td>';
    echo '</tr>';
    
    echo '</table>';
    echo '</body></html>';
}

function generatePDFReport($trips, $start_date, $end_date, $period) {
    // Generate HTML content for PDF
    $html = generatePDFHTML($trips, $start_date, $end_date, $period);
    
    // Try to use built-in PDF generation or fallback to HTML
    if (class_exists('DOMDocument') && extension_loaded('mbstring')) {
        // Use simple HTML to PDF conversion
        generateSimplePDF($html, $period);
    } else {
        // Fallback: Generate HTML file that can be printed to PDF
        generatePrintablePDF($html, $period);
    }
}

function generatePDFHTML($trips, $start_date, $end_date, $period) {
    $totalTrips = 0;
    $completedTrips = 0;
    $totalDuration = 0;
    
    $tableRows = '';
    foreach ($trips as $trip) {
        $totalTrips++;
        $status = $trip['time_in'] ? 'Completed' : 'In Progress';
        if ($trip['time_in']) {
            $completedTrips++;
            $totalDuration += isset($trip['duration_minutes']) ? $trip['duration_minutes'] : 0;
        }
        
        $duration = '';
        if ($trip['duration_minutes']) {
            $hours = floor($trip['duration_minutes'] / 60);
            $minutes = $trip['duration_minutes'] % 60;
            $duration = $hours . 'h ' . $minutes . 'm';
        }
        
        $tableRows .= '<tr>
            <td>' . htmlspecialchars($trip['driver_name']) . '</td>
            <td>' . htmlspecialchars($trip['destination']) . '</td>
            <td>' . formatDateTime($trip['time_out']) . '</td>
            <td>' . ($trip['time_in'] ? formatDateTime($trip['time_in']) : 'Still Out') . '</td>
            <td>' . $duration . '</td>
            <td>' . $status . '</td>
            <td>' . htmlspecialchars(isset($trip['notes']) ? $trip['notes'] : '') . '</td>
        </tr>';
    }
    
    return '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Driver Report</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
            .header { text-align: center; margin-bottom: 30px; }
            .header h1 { color: #2563eb; margin-bottom: 10px; font-size: 24px; }
            .period { color: #64748b; margin-bottom: 20px; font-size: 14px; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            th, td { border: 1px solid #ddd; padding: 6px; text-align: left; font-size: 11px; }
            th { background-color: #2563eb; color: white; font-weight: bold; }
            .summary { background-color: #f8fafc; padding: 15px; border: 1px solid #ddd; }
            .summary h3 { margin-top: 0; color: #2563eb; }
            .summary p { margin: 5px 0; }
            @media print { 
                body { margin: 0; } 
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Driver Tracking Report</h1>
            <div class="period">Period: ' . formatDate($start_date) . ' to ' . formatDate($end_date) . '</div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Driver</th>
                    <th>Destination</th>
                    <th>Time Out</th>
                    <th>Time In</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                ' . $tableRows . '
            </tbody>
        </table>
        
        <div class="summary">
            <h3>Summary</h3>
            <p><strong>Total Trips:</strong> ' . $totalTrips . '</p>
            <p><strong>Completed Trips:</strong> ' . $completedTrips . '</p>
            <p><strong>Trips in Progress:</strong> ' . ($totalTrips - $completedTrips) . '</p>
            <p><strong>Total Duration:</strong> ' . floor($totalDuration / 60) . 'h ' . ($totalDuration % 60) . 'm</p>
        </div>
        
        <div class="no-print" style="margin-top: 20px; text-align: center; background: #e0f2fe; padding: 15px; border-radius: 5px;">
            <p><strong>To save as PDF:</strong> Press Ctrl+P (Windows) or Cmd+P (Mac), then select "Save as PDF" as the destination.</p>
        </div>
    </body>
    </html>';
}

function generateSimplePDF($html, $period) {
    // Set headers for HTML display that can be printed to PDF
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="driver_report_' . $period . '_' . date('Y-m-d') . '.html"');
    echo $html;
}

function generatePrintablePDF($html, $period) {
    // Set headers for HTML display
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
}
?>
