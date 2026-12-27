<?php

namespace App\Http\Controllers\API\v1;

use App\Enum\Report\ReportableSubject;
use App\Enum\Report\ReportReason;
use App\Enum\Report\ReportStatus;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Repositories\ReportRepository;
use App\Services\Report\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use OpenApi\Spec as OA;

class ReportController extends Controller
{
    #[OA\Operation\Get(
        path: '/v1/reports',
        operationId: 'listReports',
        summary: 'List all reports. Admin only.',
        security: [new OA\Security\Requirement(scheme: 'passport'), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Report'],
        parameters: [
            new OA\Parameter(name: 'cursor', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['open', 'waiting', 'closed'])),
            new OA\Parameter(name: 'subjectType', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['Event', 'Status', 'Trip', 'User'])),
            new OA\Parameter(name: 'subjectId', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(
                name: 'subjectUserId',
                description: 'Reports on this user or on their statuses and trips',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Paginated list of reports.',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/ReportResource')),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated.'),
            new OA\Response(response: 403, description: 'Forbidden.'),
        ],
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Report::class);

        $validated = $request->validate([
            'status' => ['nullable', new Enum(ReportStatus::class)],
            'subjectType' => ['nullable', 'required_with:subjectId', new Enum(ReportableSubject::class)],
            'subjectId' => ['nullable', 'required_with:subjectType', 'integer', 'min:1'],
            'subjectUserId' => ['nullable', 'integer', 'min:1'],
        ]);

        return ReportResource::collection(new ReportRepository()->paginateOpenFirst(
            status: isset($validated['status']) ? ReportStatus::from($validated['status']) : null,
            subjectType: isset($validated['subjectType']) ? ReportableSubject::from($validated['subjectType']) : null,
            subjectId: isset($validated['subjectId']) ? (int) $validated['subjectId'] : null,
            subjectUserId: isset($validated['subjectUserId']) ? (int) $validated['subjectUserId'] : null,
        ));
    }

    #[OA\Operation\Get(
        path: '/v1/reports/{id}',
        operationId: 'getReport',
        summary: 'Get a single report with activity log. Admin only.',
        security: [new OA\Security\Requirement(scheme: 'passport'), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Report'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Report details including activity log.',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(property: 'data', schema: new OA\Schema(ref: '#/components/schemas/ReportResource')),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated.'),
            new OA\Response(response: 403, description: 'Forbidden.'),
            new OA\Response(response: 404, description: 'Not found.'),
        ],
    )]
    public function show(string $reportId): ReportResource
    {
        $report = new ReportRepository()->getWithModerationContext($reportId);
        $this->authorize('view', $report);

        return new ReportResource($report);
    }

    #[OA\Operation\Post(
        path: '/v1/reports',
        operationId: 'createReport',
        summary: 'Report a Status, Event or User to the admins.',
        security: [new OA\Security\Requirement(scheme: 'passport'), new OA\Security\Requirement(scheme: 'token')],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType\Json(
                required: ['subjectType', 'subjectId', 'reason', 'description'],
                properties: [
                    new OA\Property(
                        property: 'subjectType',
                        schema: new OA\Schema(type: 'string', example: 'Status', enum: ['Event', 'Status', 'Trip', 'User']),
                    ),
                    new OA\Property(property: 'subjectId', schema: new OA\Schema(description: 'UUID of the subject. The legacy ID is still accepted.', example: '00000000-0000-0000-0000-000000000000', oneOf: [new OA\Schema(type: 'string', format: 'uuid'), new OA\Schema(type: 'integer')])),
                    new OA\Property(
                        property: 'reason',
                        schema: new OA\Schema(type: 'string', example: 'inappropriate', enum: ['inappropriate', 'implausible', 'spam', 'illegal', 'other']),
                    ),
                    new OA\Property(
                        property: 'description',
                        schema: new OA\Schema(type: 'string', example: 'The status is inappropriate because...'),
                    ),
                ],
            ),
        ),
        tags: ['Report'],
        responses: [
            new OA\Response(response: 201, description: 'The report was successfully created.'),
            new OA\Response(response: 401, description: 'The user is not authenticated.'),
            new OA\Response(response: 404, description: 'No subject with this UUID.'),
            new OA\Response(response: 422, description: 'The given data was invalid.'),
        ],
    )]
    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'subjectType' => ['required', new Enum(ReportableSubject::class)],
            'subjectId' => ['required', Rule::when(Str::isUuid((string) $request->input('subjectId')), ['uuid'], ['integer', 'min:1'])],
            'reason' => ['required', new Enum(ReportReason::class)],
            'description' => ['required', 'string', 'min:10'],
        ]);

        new ReportService()->report(
            subjectType: ReportableSubject::from($validated['subjectType']),
            subjectId: $validated['subjectId'],
            reason: ReportReason::from($validated['reason']),
            description: $validated['description'],
            reporter: auth()->user(),
        );

        return response()->noContent(201, ['Content-Type' => 'application/json']);
    }

    #[OA\Operation\Put(
        path: '/v1/reports/{id}',
        operationId: 'updateReport',
        summary: 'Update a report status. Admin only.',
        tags: ['Report'],
    )]
    #[OA\Operation\Patch(
        path: '/v1/reports/{id}',
        operationId: 'patchReport',
        summary: 'Update a report status. Admin only.',
        tags: ['Report'],
    )]
    #[OA\Security\Requirement(scheme: 'passport', fan: OA\Fan::All)]
    #[OA\Security\Requirement(scheme: 'token', fan: OA\Fan::All)]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType\Json(
            required: ['status'],
            properties: [
                new OA\Property(property: 'status', schema: new OA\Schema(type: 'string', enum: ['open', 'waiting', 'closed'])),
                new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true)),
                new OA\Property(property: 'applyToSameSubject', schema: new OA\Schema(description: 'Also update the other open and waiting reports on the same subject', type: 'boolean', nullable: true)),
            ],
        ),
        fan: OA\Fan::All,
    )]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'), fan: OA\Fan::All)]
    #[OA\Response(response: 204, description: 'Report updated.', fan: OA\Fan::All)]
    #[OA\Response(response: 403, description: 'Forbidden.', fan: OA\Fan::All)]
    #[OA\Response(response: 404, description: 'Not found.', fan: OA\Fan::All)]
    public function update(Request $request, string $reportId): Response
    {
        $report = Report::findOrFail($reportId);
        $this->authorize('update', $report);

        $validated = $request->validate([
            'status' => ['required', new Enum(ReportStatus::class)],
            'description' => ['nullable', 'string', 'max:255'],
            'applyToSameSubject' => ['nullable', 'boolean'],
        ]);

        new ReportService()->update(
            report: $report,
            admin: auth()->user(),
            status: ReportStatus::from($validated['status']),
            note: $validated['description'] ?? null,
            applyToSameSubject: (bool) ($validated['applyToSameSubject'] ?? false),
        );

        return response()->noContent();
    }
}
