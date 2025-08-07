<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">API Documentation</h5>
                </div>
                <div class="card-body">
                    <p>
                        The Printer Monitor system provides a RESTful API for integrating with external systems.
                        This documentation describes the available endpoints, their parameters, and response formats.
                    </p>
                    
                    <h6 class="mt-3">Base URL</h6>
                    <p>All API endpoints are relative to the base URL of your Printer Monitor installation:</p>
                    <pre class="bg-light p-3 rounded"><code>{getRelativeUrl('api.php')}</code></pre>
                    
                    <h6 class="mt-3">Authentication</h6>
                    <p>
                        Some endpoints require authentication. To authenticate, you need to include your session cookie
                        in the request. You can obtain a session cookie by logging in through the web interface.
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Printers Endpoint -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Printers Endpoint</h5>
                </div>
                <div class="card-body">
                    <h6>Description</h6>
                    <p>
                        The printers endpoint returns a list of all active printers and their OIDs to monitor.
                        This endpoint is typically used by monitoring agents to determine which printers to monitor
                        and which OIDs to query for each printer.
                    </p>
                    
                    <h6 class="mt-3">URL</h6>
                    <pre class="bg-light p-3 rounded"><code>GET {getRelativeUrl('api.php')}?endpoint=printers&callback=YOUR_CALLBACK_URL</code></pre>
                    
                    <h6 class="mt-3">Parameters</h6>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Parameter</th>
                                <th>Type</th>
                                <th>Required</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>endpoint</td>
                                <td>string</td>
                                <td>Yes</td>
                                <td>Must be "printers"</td>
                            </tr>
                            <tr>
                                <td>callback</td>
                                <td>string</td>
                                <td>Yes</td>
                                <td>URL where monitoring agents should submit their data</td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <h6 class="mt-3">Response</h6>
                    <p>The response is a JSON object with the following structure:</p>
                    <pre class="bg-light p-3 rounded"><code>{
  "status": "success",
  "message": "",
  "data": {
    "printers": [
      {
        "id": 1,
        "name": "Printer 1",
        "hostname": "printer1.example.com",
        "oids": [
          {
            "id": 1,
            "string": ".1.3.6.1.4.1.1347.42.2.5.1.1.3.1",
            "type": "page_count"
          },
          {
            "id": 3,
            "string": ".1.3.6.1.2.1.43.11.1.1.8.1.1",
            "type": "toner_max"
          },
          {
            "id": 4,
            "string": ".1.3.6.1.2.1.43.11.1.1.9.1.1",
            "type": "toner_current"
          }
        ]
      },
      {
        "id": 2,
        "name": "Printer 2",
        "hostname": "printer2.example.com",
        "oids": [
          {
            "id": 2,
            "string": ".1.3.6.1.4.1.1347.43.10.1.1.12.1.1",
            "type": "page_count"
          },
          {
            "id": 3,
            "string": ".1.3.6.1.2.1.43.11.1.1.8.1.1",
            "type": "toner_max"
          },
          {
            "id": 4,
            "string": ".1.3.6.1.2.1.43.11.1.1.9.1.1",
            "type": "toner_current"
          }
        ]
      }
    ],
    "callback": "https://example.com/submit"
  }
}</code></pre>
                    
                    <h6 class="mt-3">Example (cURL)</h6>
                    <pre class="bg-light p-3 rounded"><code>curl -X GET "{getRelativeUrl('api.php')}?endpoint=printers&callback=https://example.com/submit"</code></pre>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Submit Endpoint -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Submit Endpoint</h5>
                </div>
                <div class="card-body">
                    <h6>Description</h6>
                    <p>
                        The submit endpoint accepts monitoring data from printers. This endpoint is typically used by
                        monitoring agents to submit data collected from printers.
                    </p>
                    
                    <h6 class="mt-3">URL</h6>
                    <pre class="bg-light p-3 rounded"><code>POST {getRelativeUrl('api.php')}?endpoint=submit</code></pre>
                    
                    <h6 class="mt-3">Parameters</h6>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Parameter</th>
                                <th>Type</th>
                                <th>Required</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>endpoint</td>
                                <td>string</td>
                                <td>Yes</td>
                                <td>Must be "submit"</td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <h6 class="mt-3">Request Body</h6>
                    <p>The request body must be a JSON object with the following structure:</p>
                    <pre class="bg-light p-3 rounded"><code>{
  "printer_id": 1,
  "values": [
    {
      "oid_id": 1,
      "value": 15884
    },
    {
      "oid_id": 3,
      "value": 3000
    },
    {
      "oid_id": 4,
      "value": 2400
    }
  ]
}</code></pre>
                    
                    <h6 class="mt-3">Response</h6>
                    <p>The response is a JSON object with the following structure:</p>
                    <pre class="bg-light p-3 rounded"><code>{
  "status": "success",
  "message": "Data submitted successfully",
  "data": {
    "success": 3,
    "failed": 0
  }
}</code></pre>
                    
                    <h6 class="mt-3">Example (cURL)</h6>
                    <pre class="bg-light p-3 rounded"><code>curl -X POST "{getRelativeUrl('api.php')}?endpoint=submit" \
     -H "Content-Type: application/json" \
     -d '{
  "printer_id": 1,
  "values": [
    {
      "oid_id": 1,
      "value": 15884
    },
    {
      "oid_id": 3,
      "value": 3000
    },
    {
      "oid_id": 4,
      "value": 2400
    }
  ]
}'</code></pre>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Export Printers Endpoint -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Export Printers Endpoint</h5>
                </div>
                <div class="card-body">
                    <h6>Description</h6>
                    <p>
                        The export printers endpoint returns a list of all printers with their details, including
                        current toner level and page count. This endpoint is typically used for integration with
                        Excel or PowerBI.
                    </p>
                    
                    <h6 class="mt-3">URL</h6>
                    <pre class="bg-light p-3 rounded"><code>GET {getRelativeUrl('api.php')}?endpoint=export&type=printers</code></pre>
                    
                    <h6 class="mt-3">Parameters</h6>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Parameter</th>
                                <th>Type</th>
                                <th>Required</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>endpoint</td>
                                <td>string</td>
                                <td>Yes</td>
                                <td>Must be "export"</td>
                            </tr>
                            <tr>
                                <td>type</td>
                                <td>string</td>
                                <td>Yes</td>
                                <td>Must be "printers"</td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <h6 class="mt-3">Authentication</h6>
                    <p>This endpoint requires authentication. You must include your session cookie in the request.</p>
                    
                    <h6 class="mt-3">Response</h6>
                    <p>The response is a JSON object with the following structure:</p>
                    <pre class="bg-light p-3 rounded"><code>{
  "status": "success",
  "message": "",
  "data": {
    "printers": [
      {
        "id": 1,
        "name": "Printer 1",
        "hostname": "printer1.example.com",
        "description": "Office printer",
        "lastUpdated": "2025-08-07 19:00:00",
        "created": "2025-08-01 12:00:00",
        "active": true,
        "tonerLevel": 80,
        "pageCount": 15884
      },
      {
        "id": 2,
        "name": "Printer 2",
        "hostname": "printer2.example.com",
        "description": "Conference room printer",
        "lastUpdated": "2025-08-07 19:00:00",
        "created": "2025-08-01 12:00:00",
        "active": true,
        "tonerLevel": 65,
        "pageCount": 12345
      }
    ],
    "count": 2,
    "generated": "2025-08-07 21:00:00"
  }
}</code></pre>
                    
                    <h6 class="mt-3">Example (cURL)</h6>
                    <pre class="bg-light p-3 rounded"><code>curl -X GET "{getRelativeUrl('api.php')}?endpoint=export&type=printers" \
     -H "Cookie: PHPSESSID=your_session_id"</code></pre>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Export Stats Endpoint -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Export Stats Endpoint</h5>
                </div>
                <div class="card-body">
                    <h6>Description</h6>
                    <p>
                        The export stats endpoint returns statistics for a specific printer. This endpoint is typically
                        used for integration with Excel or PowerBI.
                    </p>
                    
                    <h6 class="mt-3">URL</h6>
                    <pre class="bg-light p-3 rounded"><code>GET {getRelativeUrl('api.php')}?endpoint=export&type=stats&printer_id=1&days=30&stat_type=page_count</code></pre>
                    
                    <h6 class="mt-3">Parameters</h6>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Parameter</th>
                                <th>Type</th>
                                <th>Required</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>endpoint</td>
                                <td>string</td>
                                <td>Yes</td>
                                <td>Must be "export"</td>
                            </tr>
                            <tr>
                                <td>type</td>
                                <td>string</td>
                                <td>Yes</td>
                                <td>Must be "stats"</td>
                            </tr>
                            <tr>
                                <td>printer_id</td>
                                <td>integer</td>
                                <td>Yes</td>
                                <td>ID of the printer to get statistics for</td>
                            </tr>
                            <tr>
                                <td>days</td>
                                <td>integer</td>
                                <td>No</td>
                                <td>Number of days to get statistics for (default: 30)</td>
                            </tr>
                            <tr>
                                <td>stat_type</td>
                                <td>string</td>
                                <td>No</td>
                                <td>Type of statistics to get (default: page_count, options: page_count, toner_max, toner_current)</td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <h6 class="mt-3">Authentication</h6>
                    <p>This endpoint requires authentication. You must include your session cookie in the request.</p>
                    
                    <h6 class="mt-3">Response for page_count</h6>
                    <p>When stat_type is page_count, the response is a JSON object with the following structure:</p>
                    <pre class="bg-light p-3 rounded"><code>{
  "status": "success",
  "message": "",
  "data": {
    "printer": {
      "id": 1,
      "name": "Printer 1",
      "hostname": "printer1.example.com"
    },
    "type": "page_count",
    "days": 30,
    "stats": [
      {
        "date": "2025-08-01",
        "count": 123
      },
      {
        "date": "2025-08-02",
        "count": 456
      },
      {
        "date": "2025-08-03",
        "count": 789
      }
    ],
    "generated": "2025-08-07 21:00:00"
  }
}</code></pre>
                    
                    <h6 class="mt-3">Response for other stat types</h6>
                    <p>When stat_type is toner_max or toner_current, the response is a JSON object with the following structure:</p>
                    <pre class="bg-light p-3 rounded"><code>{
  "status": "success",
  "message": "",
  "data": {
    "printer": {
      "id": 1,
      "name": "Printer 1",
      "hostname": "printer1.example.com"
    },
    "type": "toner_current",
    "days": 30,
    "stats": [
      {
        "statId": 1,
        "rawValue": 2400,
        "calculatedValue": 80,
        "timestamp": "2025-08-01 12:00:00"
      },
      {
        "statId": 2,
        "rawValue": 2100,
        "calculatedValue": 70,
        "timestamp": "2025-08-02 12:00:00"
      },
      {
        "statId": 3,
        "rawValue": 1800,
        "calculatedValue": 60,
        "timestamp": "2025-08-03 12:00:00"
      }
    ],
    "generated": "2025-08-07 21:00:00"
  }
}</code></pre>
                    
                    <h6 class="mt-3">Example (cURL)</h6>
                    <pre class="bg-light p-3 rounded"><code>curl -X GET "{getRelativeUrl('api.php')}?endpoint=export&type=stats&printer_id=1&days=30&stat_type=page_count" \
     -H "Cookie: PHPSESSID=your_session_id"</code></pre>
                </div>
            </div>
        </div>
    </div>
</div>