<?php

namespace Zeeway\Controllers\Admin;

use Zeeway\Services\LicenseStatusService;
use Zeeway\Services\ReportGenerationService;
use Zeeway\Services\LicensingAnalyticsService;
use Zeeway\Models\License;
use WHMCS\Database\Capsule as DatabaseCapsule;
use Exception;

/**
 * Licensing Reports Controller
 * 
 * Handles generation and display of comprehensive licensing reports
 * for administrative oversight and compliance tracking.
 */
class LicensingReportsController
{
    private LicenseStatusService $statusService;
    private ReportGenerationService $reportService;
    private LicensingAnalyticsService $analyticsService;
    
    // Available report types
    private array $reportTypes = [
        'status_report' => [
            'name' => 'License Status Report',
            'description' => 'Current status of all licensed services',
            'category' => 'operational'
        ],
        'validation_history' => [
            'name' => 'Validation History Report',
            'description' => 'Detailed validation logs and history',
            'category' => 'audit'
        ],
        'grace_period_report' => [
            'name' => 'Grace Period Report',
            'description' => 'Services currently in grace period',
            'category' => 'compliance'
        ],
        'compliance_report' => [
            'name' => 'Compliance Report',
            'description' => 'License compliance over time',
            'category' => 'compliance'
        ],
        'performance_report' => [
            'name' => 'Performance Report',
            'description' => 'Validation performance and reliability metrics',
            'category' => 'technical'
        ],
        'trends_analysis' => [
            'name' => 'Trends Analysis',
            'description' => 'License usage patterns and trends',
            'category' => 'analytics'
        ]
    ];

    public function __construct()
    {
        $this->statusService = new LicenseStatusService();
        $this->reportService = new ReportGenerationService();
        $this->analyticsService = new LicensingAnalyticsService();
    }

    /**
     * Show reports dashboard
     */
    public function showReportsDashboard(): array
    {
        try {
            return [
                'page' => 'reports',
                'title' => 'Licensing Reports & Analytics',
                'report_types' => $this->reportTypes,
                'recent_reports' => $this->getRecentReports(),
                'quick_stats' => $this->getQuickStats(),
                'scheduled_reports' => $this->getScheduledReports()
            ];

        } catch (Exception $e) {
            return [
                'page' => 'reports',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Generate specific report
     */
    public function generateReport(string $reportType, array $parameters = []): array
    {
        try {
            if (!isset($this->reportTypes[$reportType])) {
                throw new Exception("Unknown report type: {$reportType}");
            }

            $reportData = $this->getReportData($reportType, $parameters);
            $reportMeta = $this->reportTypes[$reportType];

            return [
                'success' => true,
                'report_type' => $reportType,
                'report_name' => $reportMeta['name'],
                'generated_at' => date('Y-m-d H:i:s'),
                'parameters' => $parameters,
                'data' => $reportData,
                'summary' => $this->generateReportSummary($reportType, $reportData),
                'charts' => $this->generateReportCharts($reportType, $reportData)
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'report_type' => $reportType
            ];
        }
    }

    /**
     * Export report in specified format
     */
    public function exportReport(string $reportType, string $format, array $parameters = []): void
    {
        try {
            $reportData = $this->generateReport($reportType, $parameters);
            
            if (!$reportData['success']) {
                throw new Exception($reportData['error']);
            }

            switch (strtolower($format)) {
                case 'pdf':
                    $this->reportService->exportToPDF($reportData);
                    break;
                    
                case 'csv':
                    $this->reportService->exportToCSV($reportData);
                    break;
                    
                case 'excel':
                    $this->reportService->exportToExcel($reportData);
                    break;
                    
                default:
                    throw new Exception("Unsupported export format: {$format}");
            }

        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * Handle AJAX requests for reports
     */
    public function handleAjaxRequest(): void
    {
        $action = $_GET['action'] ?? '';
        
        header('Content-Type: application/json');

        try {
            switch ($action) {
                case 'generate_report':
                    $reportType = $_POST['report_type'] ?? '';
                    $parameters = $_POST['parameters'] ?? [];
                    echo json_encode($this->generateReport($reportType, $parameters));
                    break;

                case 'get_report_preview':
                    $reportType = $_GET['report_type'] ?? '';
                    echo json_encode($this->getReportPreview($reportType));
                    break;

                case 'schedule_report':
                    $config = $_POST;
                    echo json_encode($this->scheduleReport($config));
                    break;

                case 'get_analytics':
                    $timeframe = $_GET['timeframe'] ?? '30days';
                    echo json_encode($this->getAnalytics($timeframe));
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['error' => 'Invalid action']);
            }

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * Get report data based on type
     */
    private function getReportData(string $reportType, array $parameters): array
    {
        $dateFrom = $parameters['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
        $dateTo = $parameters['date_to'] ?? date('Y-m-d');
        $serviceTypes = $parameters['service_types'] ?? null;

        switch ($reportType) {
            case 'status_report':
                return $this->generateStatusReportData($serviceTypes);
                
            case 'validation_history':
                return $this->generateValidationHistoryData($dateFrom, $dateTo, $serviceTypes);
                
            case 'grace_period_report':
                return $this->generateGracePeriodReportData();
                
            case 'compliance_report':
                return $this->generateComplianceReportData($dateFrom, $dateTo);
                
            case 'performance_report':
                return $this->generatePerformanceReportData($dateFrom, $dateTo);
                
            case 'trends_analysis':
                return $this->generateTrendsAnalysisData($dateFrom, $dateTo);
                
            default:
                throw new Exception("Report data generator not implemented for: {$reportType}");
        }
    }

    /**
     * Generate status report data
     */
    private function generateStatusReportData(?array $serviceTypes): array
    {
        $overview = $this->statusService->getStatusOverview();
        
        $data = [
            'overview' => $overview,
            'services' => []
        ];

        foreach ($overview['services'] as $service) {
            if ($serviceTypes === null || in_array($service['service_type'], $serviceTypes)) {
                $data['services'][] = [
                    'service_type' => $service['service_type'],
                    'license_code' => $service['license_code'],
                    'status' => $service['status'],
                    'status_label' => $service['status_label'],
                    'last_validated' => $service['last_validated'],
                    'needs_attention' => $service['needs_attention'],
                    'days_in_grace' => $service['days_in_grace'],
                    'validation_count' => $service['validation_count']
                ];
            }
        }

        return $data;
    }

    /**
     * Generate validation history data
     */
    private function generateValidationHistoryData(string $dateFrom, string $dateTo, ?array $serviceTypes): array
    {
        try {
            $query = DatabaseCapsule::table('mod_zw_licenses')
                ->whereNotNull('last_validated_at')
                ->whereBetween('last_validated_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);

            if ($serviceTypes) {
                $query->whereIn('service_type', $serviceTypes);
            }

            $validations = $query->orderBy('last_validated_at', 'desc')->get();

            $data = [
                'total_validations' => count($validations),
                'date_range' => ['from' => $dateFrom, 'to' => $dateTo],
                'validations' => []
            ];

            foreach ($validations as $validation) {
                $response = json_decode($validation->last_validation_response, true);
                
                $data['validations'][] = [
                    'service_type' => $validation->service_type,
                    'license_code' => $validation->license_code,
                    'validated_at' => $validation->last_validated_at,
                    'status' => $validation->status,
                    'response_time' => $response['response_time'] ?? null,
                    'success' => $validation->status === License::STATUS_VALID,
                    'failures' => $validation->validation_failures,
                    'server_ip' => $validation->server_ip
                ];
            }

            return $data;

        } catch (Exception $e) {
            return [
                'error' => 'Failed to generate validation history: ' . $e->getMessage(),
                'validations' => []
            ];
        }
    }

    /**
     * Generate grace period report data
     */
    private function generateGracePeriodReportData(): array
    {
        try {
            $graceLicenses = DatabaseCapsule::table('mod_zw_licenses')
                ->where('status', License::STATUS_GRACE)
                ->get();

            $data = [
                'total_in_grace' => count($graceLicenses),
                'services' => []
            ];

            foreach ($graceLicenses as $license) {
                $graceStart = new \DateTime($license->grace_period_start);
                $graceEnd = clone $graceStart;
                $graceEnd->add(new \DateInterval('PT' . License::GRACE_PERIOD_HOURS . 'H'));
                $now = new \DateTime();
                
                $diff = $now->diff($graceEnd);
                $hoursRemaining = ($diff->days * 24) + $diff->h;
                
                if ($diff->invert) {
                    $hoursRemaining = 0;
                }

                $data['services'][] = [
                    'service_type' => $license->service_type,
                    'license_code' => $license->license_code,
                    'grace_started' => $license->grace_period_start,
                    'grace_ends' => $graceEnd->format('Y-m-d H:i:s'),
                    'hours_remaining' => $hoursRemaining,
                    'days_remaining' => ceil($hoursRemaining / 24),
                    'critical' => $hoursRemaining <= 24,
                    'server_ip' => $license->server_ip
                ];
            }

            // Sort by hours remaining (most critical first)
            usort($data['services'], function($a, $b) {
                return $a['hours_remaining'] - $b['hours_remaining'];
            });

            return $data;

        } catch (Exception $e) {
            return [
                'error' => 'Failed to generate grace period report: ' . $e->getMessage(),
                'services' => []
            ];
        }
    }

    /**
     * Generate compliance report data
     */
    private function generateComplianceReportData(string $dateFrom, string $dateTo): array
    {
        try {
            $licenses = DatabaseCapsule::table('mod_zw_licenses')->get();
            
            $data = [
                'period' => ['from' => $dateFrom, 'to' => $dateTo],
                'compliance_summary' => [
                    'total_services' => count($licenses),
                    'compliant' => 0,
                    'non_compliant' => 0,
                    'grace_period' => 0,
                    'compliance_rate' => 0
                ],
                'services' => []
            ];

            foreach ($licenses as $license) {
                $isCompliant = in_array($license->status, [License::STATUS_VALID]);
                $inGrace = $license->status === License::STATUS_GRACE;
                
                if ($isCompliant) {
                    $data['compliance_summary']['compliant']++;
                } elseif ($inGrace) {
                    $data['compliance_summary']['grace_period']++;
                } else {
                    $data['compliance_summary']['non_compliant']++;
                }

                $data['services'][] = [
                    'service_type' => $license->service_type,
                    'license_code' => $license->license_code,
                    'status' => $license->status,
                    'compliant' => $isCompliant,
                    'last_validated' => $license->last_validated_at,
                    'validation_failures' => $license->validation_failures
                ];
            }

            $data['compliance_summary']['compliance_rate'] = $data['compliance_summary']['total_services'] > 0
                ? round(($data['compliance_summary']['compliant'] / $data['compliance_summary']['total_services']) * 100, 2)
                : 0;

            return $data;

        } catch (Exception $e) {
            return [
                'error' => 'Failed to generate compliance report: ' . $e->getMessage(),
                'compliance_summary' => []
            ];
        }
    }

    /**
     * Generate performance report data
     */
    private function generatePerformanceReportData(string $dateFrom, string $dateTo): array
    {
        $metrics = $this->statusService->getPerformanceMetrics();
        
        return [
            'period' => ['from' => $dateFrom, 'to' => $dateTo],
            'metrics' => $metrics,
            'performance_summary' => [
                'average_response_time' => $metrics['average_response_time'],
                'success_rate' => $metrics['success_rate'],
                'total_validations' => $metrics['total_validations'],
                'validations_today' => $metrics['validations_today'],
                'fastest_validation' => $metrics['fastest_validation'],
                'slowest_validation' => $metrics['slowest_validation']
            ]
        ];
    }

    /**
     * Generate trends analysis data
     */
    private function generateTrendsAnalysisData(string $dateFrom, string $dateTo): array
    {
        return $this->analyticsService->getTrendsAnalysis($dateFrom, $dateTo);
    }

    /**
     * Generate report summary
     */
    private function generateReportSummary(string $reportType, array $data): array
    {
        switch ($reportType) {
            case 'status_report':
                return [
                    'total_services' => count($data['services']),
                    'healthy_services' => count(array_filter($data['services'], function($s) { 
                        return $s['status'] === 'healthy'; 
                    })),
                    'services_needing_attention' => count(array_filter($data['services'], function($s) { 
                        return $s['needs_attention']; 
                    }))
                ];

            case 'validation_history':
                $successful = count(array_filter($data['validations'], function($v) { 
                    return $v['success']; 
                }));
                return [
                    'total_validations' => $data['total_validations'],
                    'successful_validations' => $successful,
                    'failed_validations' => $data['total_validations'] - $successful,
                    'success_rate' => $data['total_validations'] > 0 
                        ? round(($successful / $data['total_validations']) * 100, 2) 
                        : 0
                ];

            case 'grace_period_report':
                return [
                    'total_in_grace' => $data['total_in_grace'],
                    'critical_services' => count(array_filter($data['services'], function($s) { 
                        return $s['critical']; 
                    }))
                ];

            default:
                return [];
        }
    }

    /**
     * Generate report charts data
     */
    private function generateReportCharts(string $reportType, array $data): array
    {
        // Chart generation would depend on the specific charting library
        // This is a placeholder for chart data structure
        
        switch ($reportType) {
            case 'status_report':
                return [
                    'status_pie_chart' => [
                        'type' => 'pie',
                        'data' => [
                            'healthy' => count(array_filter($data['services'], function($s) { 
                                return $s['status'] === 'healthy'; 
                            })),
                            'warning' => count(array_filter($data['services'], function($s) { 
                                return $s['status'] === 'warning'; 
                            })),
                            'critical' => count(array_filter($data['services'], function($s) { 
                                return $s['status'] === 'critical'; 
                            }))
                        ]
                    ]
                ];

            case 'performance_report':
                return [
                    'response_time_trend' => [
                        'type' => 'line',
                        'data' => [] // Would be populated with time series data
                    ]
                ];

            default:
                return [];
        }
    }

    /**
     * Helper methods
     */
    private function getRecentReports(): array
    {
        // Would query recent report generations from database
        return [];
    }

    private function getQuickStats(): array
    {
        $overview = $this->statusService->getStatusOverview();
        return [
            'total_services' => $overview['total_services'],
            'healthy_percentage' => $overview['total_services'] > 0 
                ? round(($overview['healthy'] / $overview['total_services']) * 100, 1)
                : 0,
            'services_in_grace' => $overview['in_grace'],
            'critical_issues' => $overview['critical']
        ];
    }

    private function getScheduledReports(): array
    {
        // Would query scheduled reports from database
        return [];
    }

    private function getReportPreview(string $reportType): array
    {
        return [
            'success' => true,
            'preview' => 'Report preview for ' . $reportType,
            'estimated_size' => '10 KB',
            'estimated_time' => '2 seconds'
        ];
    }

    private function scheduleReport(array $config): array
    {
        return [
            'success' => true,
            'message' => 'Report scheduled successfully',
            'schedule_id' => uniqid()
        ];
    }

    private function getAnalytics(string $timeframe): array
    {
        return $this->analyticsService->getAnalytics($timeframe);
    }
}
