<html lang='en'>
<head>
    <title>Feed_Electrolyte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container text-center">
    <div class="row justify-content-center">
        <div class="col-md-6 bg-white p-5 rounded shadow">
            <h2 class="text-center mb-4">Upload Your CSV or XLSX File</h2>

            <form action="upload.php" method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label for="formFile" class="form-label">Choose file</label>
                    <input 
                        class="form-control" 
                        type="file" 
                        id="formFile" 
                        name="file" 
                        accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary w-100 mb-3">Upload</button>
            </form>

            <!-- Button to run exe on server -->
            <form action="run_exe.php" method="POST">
                <button type="submit" class="btn btn-success w-100">Run EXE</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
