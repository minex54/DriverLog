<?php
require_once 'config.php';

// Simple PDF generation class using FPDF-like approach
class SimplePDF {
    private $content = '';
    private $title = '';
    
    public function __construct($title = 'Report') {
        $this->title = $title;
    }
    
    public function generateDriverReport($trips, $start_date, $end_date, $period) {
        // Calculate statistics
        $totalTrips = count($trips);
        $completedTrips = 0;
        $totalDuration = 0;
        
        foreach ($trips as $trip) {
            if ($trip['time_in']) {
                $completedTrips++;
                $totalDuration += isset($trip['duration_minutes']) ? $trip['duration_minutes'] : 0;
            }
        }
        
        // Generate PDF content using HTML/CSS that browsers can convert to PDF
        $html = $this->generateReportHTML($trips, $start_date, $end_date, $period, $totalTrips, $completedTrips, $totalDuration);
        
        // Output as HTML that can be printed to PDF
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
    }
    
    private function generateReportHTML($trips, $start_date, $end_date, $period, $totalTrips, $completedTrips, $totalDuration) {
        $tableRows = '';
        foreach ($trips as $trip) {
            $status = $trip['time_in'] ? 'Completed' : 'In Progress';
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
    <title>Driver Tracking Report</title>
    <style>
        @page {
            size: A4;
            margin: 1cm;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
            color: #333;
        }
        
        .header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 15px;
        }
        
        .header h1 {
            color: #2563eb;
            font-size: 20px;
            margin: 0 0 8px 0;
            font-weight: bold;
        }
        
        .period {
            color: #64748b;
            font-size: 12px;
            margin: 0;
        }
        
        .company-info {
            text-align: center;
            font-size: 10px;
            color: #64748b;
            margin-bottom: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 10px;
        }
        
        th, td {
            border: 1px solid #ddd;
            padding: 6px 4px;
            text-align: left;
            vertical-align: top;
        }
        
        th {
            background-color: #2563eb;
            color: white;
            font-weight: bold;
            font-size: 10px;
        }
        
        tr:nth-child(even) {
            background-color: #f8fafc;
        }
        
        .summary {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        
        .summary h3 {
            margin: 0 0 10px 0;
            color: #2563eb;
            font-size: 14px;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        
        .summary p {
            margin: 3px 0;
            font-size: 11px;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
        }
        
        .print-instructions {
            background: #e0f2fe;
            border: 1px solid #0284c7;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            text-align: center;
        }
        
        .print-instructions h4 {
            margin: 0 0 10px 0;
            color: #0c4a6e;
        }
        
        .print-instructions p {
            margin: 5px 0;
            font-size: 12px;
        }
        
        @media print {
            .print-instructions {
                display: none;
            }
            
            body {
                font-size: 10px;
            }
            
            .header h1 {
                font-size: 18px;
            }
            
            table {
                font-size: 9px;
            }
            
            th, td {
                padding: 4px 3px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="report-logo" style="background: rgba(30, 58, 138, 0.1); padding: 15px; border-radius: 10px; border: 2px solid #1e3a8a; margin-bottom: 20px; text-align: center;">
            <h1 style="color: #1e3a8a; display: inline; font-size: 28px; font-weight: bold; text-shadow: 1px 1px 2px rgba(0,0,0,0.1);">Alliance</h1>
            <span style="color: #1e3a8a; font-size: 16px; font-weight: 600; margin-left: 8px;">Insurance</span>
            <div style="color: #64748b; font-size: 12px; margin-top: 5px;">Fleet Management Solutions</div>
        </div>
        <h2>&#x1F697; Driver Tracking Report</h2>
        <p class="period">Period: ' . formatDate($start_date) . ' to ' . formatDate($end_date) . '</p>
    </div>
    
    <div class="company-info">
        <p><strong>Alliance Insurance</strong> - Fleet Management System</p>
        <p>Generated on: ' . date('Y-m-d H:i:s') . ' | Report Type: ' . ucfirst($period) . '</p>
    </div>
    
    <div class="print-instructions">
        <h4>&#x1F4C4; How to Save as PDF</h4>
        <p><strong>Windows:</strong> Press Ctrl+P &rarr; Select "Microsoft Print to PDF" or "Save as PDF"</p>
        <p><strong>Mac:</strong> Press Cmd+P &rarr; Click "PDF" dropdown &rarr; Select "Save as PDF"</p>
        <p><strong>Chrome/Edge:</strong> Press Ctrl+P &rarr; Destination: "Save as PDF"</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th style="width: 12%;">Driver</th>
                <th style="width: 20%;">Destination</th>
                <th style="width: 15%;">Time Out</th>
                <th style="width: 15%;">Time In</th>
                <th style="width: 10%;">Duration</th>
                <th style="width: 10%;">Status</th>
                <th style="width: 18%;">Notes</th>
            </tr>
        </thead>
        <tbody>
            ' . $tableRows . '
        </tbody>
    </table>
    
    <div class="summary">
        <h3>&#x1F4CA; Report Summary</h3>
        <div class="summary-grid">
            <div>
                <p><strong>Total Trips:</strong> ' . $totalTrips . '</p>
                <p><strong>Completed Trips:</strong> ' . $completedTrips . '</p>
            </div>
            <div>
                <p><strong>Trips in Progress:</strong> ' . ($totalTrips - $completedTrips) . '</p>
                <p><strong>Total Duration:</strong> ' . floor($totalDuration / 60) . 'h ' . ($totalDuration % 60) . 'm</p>
            </div>
        </div>
    </div>
    
    <div class="footer">
        <p>Driver Tracking System | Generated: ' . date('Y-m-d H:i:s') . '</p>
    </div>
    
    <script>
        // Auto-focus for printing
        window.onload = function() {
            // Add print button
            var printBtn = document.createElement("button");
            printBtn.innerHTML = "Print/Save as PDF";
            printBtn.style.cssText = "position: fixed; top: 10px; right: 10px; z-index: 1000; padding: 10px 15px; background: #2563eb; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 12px;";
            printBtn.onclick = function() { window.print(); };
            document.body.appendChild(printBtn);
        };
    </script>
</body>
</html>';
    }
}

// Handle PDF generation request
if (isset($_GET['action']) && $_GET['action'] === 'generate_pdf') {
    $db = new Database();
    
    $period = isset($_GET['period']) ? $_GET['period'] : 'daily';
    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';
    
    // Determine date range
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
    
    // Generate PDF
    $pdf = new SimplePDF('Driver Report');
    $pdf->generateDriverReport($trips, $start_date, $end_date, $period);
}
?>
