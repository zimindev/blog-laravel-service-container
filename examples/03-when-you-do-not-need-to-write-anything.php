<?php

final class ReportController
{
    public function __construct(private ReportBuilder $builder) {}

    public function show(Request $request, PdfExporter $pdf): Response
    {
        return $pdf->download($this->builder->build($request->user()));
    }
}
