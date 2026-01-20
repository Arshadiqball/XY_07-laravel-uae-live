<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Aws\Rekognition\RekognitionClient;

class AwsController extends Controller
{
    //
    public function detectHumans(Request $request)
    {
        $imagePath1 ="https://encrypted-tbn2.gstatic.com/images?q=tbn:ANd9GcSYAV-EB9PuN64Q3Hk0N2pwnKzRYB8v_bKaNar99fb9fm12Io0f";// $request->file('image')->getPathname();
        $imagePath2='https://pbs.twimg.com/profile_images/1659804049993089024/kkdYLpy5_400x400.jpg';
        $imagePath2='https://encrypted-tbn1.gstatic.com/images?q=tbn:ANd9GcSKyC4wrXuks5QpjqavpNogKeUVtReMtN6r1e_PnSVFFfUuZHLg';
        $this->matchFaces($imagePath1,$imagePath2); exit;
        // Initialize Rekognition client
        $rekognition = new RekognitionClient([
            'version' => 'latest',
            'region'  => config('services.aws.region'),
            'credentials' => [
                'key'    => config('services.aws.key'),
                'secret' => config('services.aws.secret'),
            ],
        ]);

        // Detect humans in the image
        $result = $rekognition->detectLabels([
            'Image' => [
                'Bytes' => file_get_contents($imagePath1),
            ],
            'MinConfidence' => 70, // Adjust as needed
        ]);

        // Check if 'Person' label is present
        $containsPerson = false;
        foreach ($result['Labels'] as $label) {
            if ($label['Name'] == 'Person') {
                $containsPerson = true;
                break;
            }
        }

        // Handle the result
        if ($containsPerson) {
            return response()->json(['message' => 'Image contains humans']);
        } else {
            return response()->json(['message' => 'No humans detected']);
        }
    }
    
    public function matchFaces($imagePath1,$imagePath2)
    {
        // $imagePath1 = $request->file('image1')->getPathname();
        // $imagePath2 = $request->file('image2')->getPathname();

        // Initialize Rekognition client
        $rekognition = new RekognitionClient([
            'version' => 'latest',
            'region'  => config('services.aws.region'),
            'credentials' => [
                'key'    => config('services.aws.key'),
                'secret' => config('services.aws.secret'),
            ],
        ]);
        

        // Compare faces in the two images
        $result = $rekognition->compareFaces([
            'SimilarityThreshold' => 70, // Adjust as needed
            'SourceImage' => [
                'Bytes' => file_get_contents($imagePath1),
            ],
            'TargetImage' => [
                'Bytes' => file_get_contents($imagePath2),
            ],
        ]);
        
        
        // Check if faces match
        if (!empty($result['FaceMatches'])) {
            echo "here";
            return response()->json(['message' => 'Faces match']);
        } else {
            echo "here2";
            return response()->json(['message' => 'Faces do not match']);
        }
    }
}
