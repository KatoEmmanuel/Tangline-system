<?php
require_once("config.php");

if (isset($_POST['submit'])) {
    // Allowed file extensions
    $allowed = array('jpg', 'jpeg', 'png');

    // Function to handle file uploads
    function uploadImage($file, $folder, $allowed) {
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileError = $file['error'];
        $fileExt = explode('.', $fileName);
        $fileActualExt = strtolower(end($fileExt));

        if (!in_array($fileActualExt, $allowed)) {
            return ['error' => 'Invalid file type'];
        }

        if ($fileError !== 0) {
            return ['error' => 'Error uploading file'];
        }

        if ($fileSize > 5000000) { // Limit file size to 5MB
            return ['error' => 'File size exceeds limit'];
        }

        $rename = uniqid();
        $destination = "../$folder/" . $rename . "." . $fileActualExt;
        $url = "$folder/" . $rename . "." . $fileActualExt;

        if (move_uploaded_file($fileTmpName, $destination)) {
            return ['success' => $url];
        } else {
            return ['error' => 'Failed to move uploaded file'];
        }
    }

    // Process Extra Oral Images
    $extraOralImages = [];
    for ($i = 1; $i <= 4; $i++) {
        $fileKey = "extra_oral_$i";
        if (isset($_FILES[$fileKey])) {
            $uploadResult = uploadImage($_FILES[$fileKey], 'upload', $allowed);
            if (isset($uploadResult['success'])) {
                $extraOralImages[] = $uploadResult['success'];
            } else {
                die($uploadResult['error']); // Handle errors
            }
        }
    }
    $extraOralObservation = mysqli_real_escape_string($conn, $_POST['extra_oral_observation']);

    // Process Model Cast Images
    $modelCastImages = [];
    for ($i = 1; $i <= 5; $i++) {
        $fileKey = "model_cast_$i";
        if (isset($_FILES[$fileKey])) {
            $uploadResult = uploadImage($_FILES[$fileKey], 'upload', $allowed);
            if (isset($uploadResult['success'])) {
                $modelCastImages[] = $uploadResult['success'];
            } else {
                die($uploadResult['error']); // Handle errors
            }
        }
    }
    $modelCastObservation = mysqli_real_escape_string($conn, $_POST['model_cast_observation']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);

    // Save data to the database
    $extraOralImagesJson = json_encode($extraOralImages);
    $modelCastImagesJson = json_encode($modelCastImages);

    $insert = mysqli_query($conn, "INSERT INTO image SET
        name = '$name',
        extra_oral_images = '$extraOralImagesJson',
        extra_oral_observation = '$extraOralObservation',
        model_cast_images = '$modelCastImagesJson',
        model_cast_observation = '$modelCastObservation'
    ");

    if ($insert) {
        // Display a professional pop-up and redirect to displayImage.php
        echo "<script>
            alert('Images and observations saved successfully!');
            window.location.href = '../displayImage.php';
        </script>";
    } else {
        echo "Error saving data: " . mysqli_error($conn);
    }

    mysqli_close($conn);
}