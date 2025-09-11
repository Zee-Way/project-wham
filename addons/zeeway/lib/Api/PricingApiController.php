<?php

namespace Zeeway\Api;

use Zeeway\Models\Reseller;
use Zeeway\Models\Product;
use Zeeway\Models\PriceRule;
use Zeeway\Services\PricingService;
use Zeeway\Services\MarginService;

class PricingApiController extends BaseApiController
{
    private $pricingService;
    private $marginService;

    public function __construct()
    {
        parent::__construct();
        $this->pricingService = new PricingService();
        $this->marginService = new MarginService();
    }

    /**
     * GET /api/pricing/models
     * List all pricing models
     */
    public function getModels()
    {
        if (!$this->hasPermission('zw.pricing.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $models = PriceRule::where('enabled', 1)->get();
            $result = [];

            foreach ($models as $model) {
                $result[] = [
                    'id' => $model->id,
                    'account_id' => $model->account_id,
                    'product_group' => $model->product_group,
                    'target_margin_pct' => $model->target_margin_pct,
                    'min_margin_pct' => $model->min_margin_pct,
                    'max_margin_pct' => $model->max_margin_pct,
                    'rounding_mode' => $model->rounding_mode,
                    'floor_price' => $model->floor_price,
                    'ceil_price' => $model->ceil_price,
                    'enabled' => $model->enabled,
                    'created_at' => $model->created_at,
                    'updated_at' => $model->updated_at
                ];
            }

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch pricing models: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/pricing/models/{id}
     * Get specific pricing model
     */
    public function getModel($params)
    {
        if (!$this->hasPermission('zw.pricing.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $modelId = $params['id'] ?? null;
        if (!$modelId) {
            return $this->errorResponse('Model ID required', 400);
        }

        try {
            $model = PriceRule::find($modelId);
            if (!$model) {
                return $this->errorResponse('Pricing rule not found', 404);
            }

            $result = [
                'id' => $model->id,
                'account_id' => $model->account_id,
                'product_group' => $model->product_group,
                'target_margin_pct' => $model->target_margin_pct,
                'min_margin_pct' => $model->min_margin_pct,
                'max_margin_pct' => $model->max_margin_pct,
                'rounding_mode' => $model->rounding_mode,
                'floor_price' => $model->floor_price,
                'ceil_price' => $model->ceil_price,
                'enabled' => $model->enabled,
                'created_at' => $model->created_at,
                'updated_at' => $model->updated_at,
                'account' => $model->account
            ];

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch pricing model: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/pricing/models
     * Create new pricing model
     */
    public function createModel()
    {
        if (!$this->hasPermission('zw.pricing.create')) {
            return $this->errorResponse('Access denied', 403);
        }

        $data = $this->getRequestData();
        
        $required = ['account_id', 'target_margin_pct'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                return $this->errorResponse("Field '$field' is required", 400);
            }
        }

        try {
            $model = new PriceRule();
            $model->account_id = $data['account_id'];
            $model->product_group = $data['product_group'] ?? '';
            $model->target_margin_pct = $data['target_margin_pct'];
            $model->min_margin_pct = $data['min_margin_pct'] ?? 5.0;
            $model->max_margin_pct = $data['max_margin_pct'] ?? 50.0;
            $model->rounding_mode = $data['rounding_mode'] ?? 'nearest';
            $model->floor_price = $data['floor_price'] ?? null;
            $model->ceil_price = $data['ceil_price'] ?? null;
            $model->enabled = $data['enabled'] ?? 1;
            $model->save();

            return $this->successResponse([
                'id' => $model->id,
                'message' => 'Pricing model created successfully'
            ], 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create pricing model: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/pricing/models/{id}
     * Update pricing model
     */
    public function updateModel($params)
    {
        if (!$this->hasPermission('zw.pricing.edit')) {
            return $this->errorResponse('Access denied', 403);
        }

        $modelId = $params['id'] ?? null;
        if (!$modelId) {
            return $this->errorResponse('Model ID required', 400);
        }

        try {
            $model = PriceRule::find($modelId);
            if (!$model) {
                return $this->errorResponse('Pricing rule not found', 404);
            }

            $data = $this->getRequestData();
            
            if (isset($data['account_id'])) $model->account_id = $data['account_id'];
            if (isset($data['product_group'])) $model->product_group = $data['product_group'];
            if (isset($data['target_margin_pct'])) $model->target_margin_pct = $data['target_margin_pct'];
            if (isset($data['min_margin_pct'])) $model->min_margin_pct = $data['min_margin_pct'];
            if (isset($data['max_margin_pct'])) $model->max_margin_pct = $data['max_margin_pct'];
            if (isset($data['rounding_mode'])) $model->rounding_mode = $data['rounding_mode'];
            if (isset($data['floor_price'])) $model->floor_price = $data['floor_price'];
            if (isset($data['ceil_price'])) $model->ceil_price = $data['ceil_price'];
            if (isset($data['enabled'])) $model->enabled = $data['enabled'];
            
            $model->save();

            return $this->successResponse(['message' => 'Pricing rule updated successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update pricing model: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/pricing/models/{id}
     * Delete pricing model
     */
    public function deleteModel($params)
    {
        if (!$this->hasPermission('zw.pricing.delete')) {
            return $this->errorResponse('Access denied', 403);
        }

        $modelId = $params['id'] ?? null;
        if (!$modelId) {
            return $this->errorResponse('Model ID required', 400);
        }

        try {
            $model = PriceRule::find($modelId);
            if (!$model) {
                return $this->errorResponse('Pricing rule not found', 404);
            }

            // Check if rule is being used - you may want to implement this check
            // based on your business logic
            
            $model->delete();

            return $this->successResponse(['message' => 'Pricing rule deleted successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete pricing model: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/pricing/calculate
     * Calculate pricing for given parameters
     */
    public function calculatePricing()
    {
        if (!$this->hasPermission('zw.pricing.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        
        $productId = $params['product_id'] ?? null;
        $resellerId = $params['reseller_id'] ?? null;
        $quantity = $params['quantity'] ?? 1;

        if (!$productId) {
            return $this->errorResponse('Product ID required', 400);
        }

        try {
            $result = $this->pricingService->calculatePrice($productId, $resellerId, $quantity);
            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to calculate pricing: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/pricing/margins/{reseller_id}
     * Get margin settings for reseller
     */
    public function getMargins($params)
    {
        if (!$this->hasPermission('zw.pricing.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $resellerId = $params['reseller_id'] ?? null;
        if (!$resellerId) {
            return $this->errorResponse('Reseller ID required', 400);
        }

        try {
            $margins = $this->marginService->getResellerMargins($resellerId);
            return $this->successResponse($margins);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch margins: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/pricing/margins/{reseller_id}
     * Update margin settings for reseller
     */
    public function updateMargins($params)
    {
        if (!$this->hasPermission('zw.pricing.edit')) {
            return $this->errorResponse('Access denied', 403);
        }

        $resellerId = $params['reseller_id'] ?? null;
        if (!$resellerId) {
            return $this->errorResponse('Reseller ID required', 400);
        }

        try {
            $data = $this->getRequestData();
            $result = $this->marginService->updateResellerMargins($resellerId, $data);
            
            return $this->successResponse([
                'message' => 'Margins updated successfully',
                'margins' => $result
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update margins: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/pricing/validate
     * Validate pricing configuration
     */
    public function validatePricing()
    {
        if (!$this->hasPermission('zw.pricing.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            $validation = $this->pricingService->validateConfiguration($data);
            
            return $this->successResponse($validation);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to validate pricing: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/pricing/simulate
     * Simulate price changes
     */
    public function simulate()
    {
        if (!$this->hasPermission('zw.pricing.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $filters = $this->getRequestData();
            $result = $this->pricingService->simulatePriceChanges($filters);
            
            return $this->successResponse($result, 'Price simulation completed');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to simulate pricing: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/pricing/apply
     * Apply price changes
     */
    public function apply()
    {
        if (!$this->hasPermission('zw.pricing.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            $ruleIds = $data['rule_ids'] ?? [];
            $simulate = $data['simulate'] ?? false;
            
            $result = $this->pricingService->applyPriceChanges($ruleIds, $simulate);
            
            return $this->successResponse($result, 'Price changes processed');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to apply pricing: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/pricing/export/{simulation_id}
     * Export simulation results as CSV
     */
    public function exportSimulation($params)
    {
        if (!$this->hasPermission('zw.pricing.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $simulationId = $params['simulation_id'] ?? null;
        if (!$simulationId) {
            return $this->errorResponse('Simulation ID required', 400);
        }

        try {
            $csvData = $this->pricingService->exportSimulationResults($simulationId);
            
            // Set headers for CSV download
            header('Content-Type: application/csv');
            header('Content-Disposition: attachment; filename="' . $csvData['filename'] . '"');
            header('Cache-Control: no-cache, must-revalidate');
            
            // Generate CSV content
            $output = fopen('php://output', 'w');
            
            // Write headers
            fputcsv($output, $csvData['headers']);
            
            // Write data rows
            foreach ($csvData['rows'] as $row) {
                fputcsv($output, $row);
            }
            
            fclose($output);
            exit;
            
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to export simulation: ' . $e->getMessage());
        }
    }
}
