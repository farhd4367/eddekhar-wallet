<?php

namespace App\Http\Controllers\Api\V1;
use OpenApi\Annotations as OA;

use App\DTOs\CreateEmployeeDTO;
use App\DTOs\UpdateEmployeeStatusDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateEmployeeRequest;
use App\Http\Requests\Api\V1\ListEmployeesRequest;
use App\Http\Requests\Api\V1\UpdateEmployeeStatusRequest;
use App\Http\Resources\Api\V1\EmployeeResource;
use App\Services\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @OA\Tag(name="Employees", description="Employee management endpoints")
 */
class EmployeeController extends Controller
{
    public function __construct(
        private readonly EmployeeService $employeeService,
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/employees",
     *     tags={"Employees"},
     *     summary="List employees with filtering and pagination",
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string", enum={"active","inactive","suspended"})),
     *     @OA\Parameter(name="department", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="search", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=15)),
     *     @OA\Response(response=200, description="Paginated list of employees")
     * )
     */
    public function index(ListEmployeesRequest $request): AnonymousResourceCollection
    {
        $employees = $this->employeeService->listEmployees(
            filters: $request->validated(),
            perPage: (int) ($request->per_page ?? 15),
        );

        return EmployeeResource::collection($employees);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/employees",
     *     tags={"Employees"},
     *     summary="Create a new employee",
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"first_name","last_name","email","base_salary"},
     *         @OA\Property(property="first_name", type="string"),
     *         @OA\Property(property="last_name", type="string"),
     *         @OA\Property(property="email", type="string", format="email"),
     *         @OA\Property(property="base_salary", type="number"),
     *         @OA\Property(property="currency", type="string", example="SAR"),
     *         @OA\Property(property="department", type="string"),
     *         @OA\Property(property="position", type="string"),
     *     )),
     *     @OA\Response(response=201, description="Employee created"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(CreateEmployeeRequest $request): JsonResponse
    {
        $employee = $this->employeeService->createEmployee(
            CreateEmployeeDTO::fromArray($request->validated())
        );

        return (new EmployeeResource($employee))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/employees/{id}",
     *     tags={"Employees"},
     *     summary="Get a single employee",
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response=200, description="Employee details"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(string $id): EmployeeResource
    {
        $employee = $this->employeeService->getEmployee($id);

        return new EmployeeResource($employee->load('wallets'));
    }

    /**
     * @OA\Patch(
     *     path="/api/v1/employees/{id}/status",
     *     tags={"Employees"},
     *     summary="Update employee status",
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"status"},
     *         @OA\Property(property="status", type="string", enum={"active","inactive","suspended"}),
     *         @OA\Property(property="reason", type="string")
     *     )),
     *     @OA\Response(response=200, description="Status updated")
     * )
     */
    public function updateStatus(UpdateEmployeeStatusRequest $request, string $id): EmployeeResource
    {
        $employee = $this->employeeService->updateStatus(
            UpdateEmployeeStatusDTO::fromArray($id, $request->validated())
        );

        return new EmployeeResource($employee);
    }
}
