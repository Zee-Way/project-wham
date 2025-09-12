<?php

namespace ZeeWay\Services;

use Exception;

/**
 * Report Generation Service
 * 
 * Handles the generation and export of reports in various formats
 * including PDF, CSV, and Excel.
 */
class ReportGenerationService
{
    private array $supportedFormats = ['pdf', 'csv', 'excel'];

    /**
     * Export report to PDF format
     */
    public function exportToPDF(array $reportData): void
    {
        try {
            $filename = $this->generateFilename($reportData, 'pdf');
            
            // Set appropriate headers for PDF download
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            
            // Generate PDF content
            $pdfContent = $this->generatePDFContent($reportData);
            
            echo $pdfContent;
            exit;

        } catch (Exception $e) {
            throw new Exception('PDF export failed: ' . $e->getMessage());
        }
    }

    /**
     * Export report to CSV format
     */
    public function exportToCSV(array $reportData): void
    {
        try {
            $filename = $this->generateFilename($reportData, 'csv');
            
            // Set appropriate headers for CSV download
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            
            // Generate CSV content
            $csvContent = $this->generateCSVContent($reportData);
            
            echo $csvContent;
            exit;

        } catch (Exception $e) {
            throw new Exception('CSV export failed: ' . $e->getMessage());
        }
    }

    /**
     * Export report to Excel format
     */
    public function exportToExcel(array $reportData): void
    {
        try {
            $filename = $this->generateFilename($reportData, 'xlsx');
            
            // Set appropriate headers for Excel download
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            
            // Generate Excel content (simplified XML format)
            $excelContent = $this->generateExcelContent($reportData);
            
            echo $excelContent;
            exit;

        } catch (Exception $e) {
            throw new Exception('Excel export failed: ' . $e->getMessage());
        }
    }

    /**
     * Generate filename for exported report
     */
    private function generateFilename(array $reportData, string $extension): string
    {
        $reportType = $reportData['report_type'] ?? 'report';
        $timestamp = date('Y-m-d_H-i-s');
        
        $filename = "zeeway_licensing_{$reportType}_{$timestamp}.{$extension}";
        
        // Clean filename
        return preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    }

    /**
     * Generate PDF content
     */
    private function generatePDFContent(array $reportData): string
    {
        // Simple PDF generation - in production you'd use a library like TCPDF or FPDF
        $content = "ZeeWay Licensing Report\n";
        $content .= "Report: " . ($reportData['report_name'] ?? 'Unknown') . "\n";
        $content .= "Generated: " . ($reportData['generated_at'] ?? date('Y-m-d H:i:s')) . "\n\n";
        
        if (isset($reportData['summary'])) {
            $content .= "Summary:\n";
            foreach ($reportData['summary'] as $key => $value) {
                $content .= "- " . ucfirst(str_replace('_', ' ', $key)) . ": {$value}\n";
            }
            $content .= "\n";
        }
        
        if (isset($reportData['data']['services'])) {
            $content .= "Services:\n";
            foreach ($reportData['data']['services'] as $service) {
                $content .= "- " . ($service['service_type'] ?? 'Unknown') . 
                           " (" . ($service['status'] ?? 'Unknown') . ")\n";
            }
        }
        
        // For a real implementation, you would use a PDF library
        // This is a simplified text-based approach
        return $content;
    }

    /**
     * Generate CSV content
     */
    private function generateCSVContent(array $reportData): string
    {
        $csv = '';
        
        // Add report header
        $csv .= "ZeeWay Licensing Report\n";
        $csv .= "Report," . ($reportData['report_name'] ?? 'Unknown') . "\n";
        $csv .= "Generated," . ($reportData['generated_at'] ?? date('Y-m-d H:i:s')) . "\n\n";
        
        // Add summary if available
        if (isset($reportData['summary'])) {
            $csv .= "Summary\n";
            foreach ($reportData['summary'] as $key => $value) {
                $csv .= '"' . ucfirst(str_replace('_', ' ', $key)) . '",' . $this->escapeCsvValue($value) . "\n";
            }
            $csv .= "\n";
        }
        
        // Add detailed data
        if (isset($reportData['data']['services'])) {
            $csv .= "Service Details\n";
            
            // Header row
            $headers = [];
            if (!empty($reportData['data']['services'])) {
                $headers = array_keys($reportData['data']['services'][0]);
                $csv .= '"' . implode('","', $headers) . '"' . "\n";
            }
            
            // Data rows
            foreach ($reportData['data']['services'] as $service) {
                $row = [];
                foreach ($headers as $header) {
                    $row[] = $this->escapeCsvValue($service[$header] ?? '');
                }
                $csv .= '"' . implode('","', $row) . '"' . "\n";
            }
        }
        
        return $csv;
    }

    /**
     * Generate Excel content (simplified XML format)
     */
    private function generateExcelContent(array $reportData): string
    {
        // Simplified Excel XML format
        $xml = '<?xml version="1.0"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        $xml .= ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n";
        $xml .= ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n";
        $xml .= ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        $xml .= ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        
        $xml .= '<Worksheet ss:Name="Report">' . "\n";
        $xml .= '<Table>' . "\n";
        
        // Report header
        $xml .= '<Row><Cell><Data ss:Type="String">ZeeWay Licensing Report</Data></Cell></Row>' . "\n";
        $xml .= '<Row><Cell><Data ss:Type="String">Report: ' . htmlspecialchars($reportData['report_name'] ?? 'Unknown') . '</Data></Cell></Row>' . "\n";
        $xml .= '<Row><Cell><Data ss:Type="String">Generated: ' . htmlspecialchars($reportData['generated_at'] ?? date('Y-m-d H:i:s')) . '</Data></Cell></Row>' . "\n";
        $xml .= '<Row></Row>' . "\n"; // Empty row
        
        // Summary section
        if (isset($reportData['summary'])) {
            $xml .= '<Row><Cell><Data ss:Type="String">Summary</Data></Cell></Row>' . "\n";
            foreach ($reportData['summary'] as $key => $value) {
                $xml .= '<Row>';
                $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars(ucfirst(str_replace('_', ' ', $key))) . '</Data></Cell>';
                $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($value) . '</Data></Cell>';
                $xml .= '</Row>' . "\n";
            }
            $xml .= '<Row></Row>' . "\n"; // Empty row
        }
        
        // Services data
        if (isset($reportData['data']['services']) && !empty($reportData['data']['services'])) {
            // Header row
            $headers = array_keys($reportData['data']['services'][0]);
            $xml .= '<Row>';
            foreach ($headers as $header) {
                $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars(ucfirst(str_replace('_', ' ', $header))) . '</Data></Cell>';
            }
            $xml .= '</Row>' . "\n";
            
            // Data rows
            foreach ($reportData['data']['services'] as $service) {
                $xml .= '<Row>';
                foreach ($headers as $header) {
                    $value = $service[$header] ?? '';
                    $xml .= '<Cell><Data ss:Type="String">' . htmlspecialchars($value) . '</Data></Cell>';
                }
                $xml .= '</Row>' . "\n";
            }
        }
        
        $xml .= '</Table>' . "\n";
        $xml .= '</Worksheet>' . "\n";
        $xml .= '</Workbook>';
        
        return $xml;
    }

    /**
     * Escape CSV values to prevent injection and formatting issues
     */
    private function escapeCsvValue($value): string
    {
        if (is_array($value)) {
            $value = implode(', ', $value);
        }
        
        $value = (string) $value;
        
        // Escape quotes and wrap in quotes if contains special characters
        if (strpos($value, '"') !== false || 
            strpos($value, ',') !== false || 
            strpos($value, "\n") !== false ||
            strpos($value, "\r") !== false) {
            $value = '"' . str_replace('"', '""', $value) . '"';
        }
        
        return $value;
    }

    /**
     * Get supported export formats
     */
    public function getSupportedFormats(): array
    {
        return $this->supportedFormats;
    }

    /**
     * Validate export format
     */
    public function isFormatSupported(string $format): bool
    {
        return in_array(strtolower($format), $this->supportedFormats);
    }
}
