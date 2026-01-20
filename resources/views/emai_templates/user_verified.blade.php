<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml"
    xmlns:o="urn:schemas-microsoft-com:office:office">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{env("APP_NAME")}}</title>    
</head>

<body style="font-family: Arial, sans-serif; background-color: #324ba6;  margin: 0; padding: 0; background: #324ba6;">
        <div style="overflow: hidden; max-width: 600px; margin: 20px auto; background: #fff; border-radius: 8px; box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);">
            
    <table border="0" cellpadding="0" cellspacing="0" height="100%" width="100% ">
        <tbody>
            <tr>
                <td align="center" valign="top">
                    <table border="0" cellpadding="0" cellspacing="0" width="600" style="background:#fff;border-radius:3px!important">
                        <tbody>
                            <tr>
                                <td style="background: #ee;">
                                    <div class="header" style="background-color: #fff; color: #000; text-align: center; padding: 15px; font-size: 22px; font-weight: bold; border-radius: 8px 8px 0 0; border-bottom: 1px solid #ddd;">
                                        <img src="{{ asset('') }}admin-assets/assets/img/tapgo.png"  style="max-width: 150px; display: block; margin: 0 auto 10px;">
                                        <h3 style="margin:0; color: #324ba6;">{{$title}}</h3>
                                    </div>
                                </td>
                            </tr>
                        <tr>
                            <td align="center" valign="top" style="background: #fff;">
                                <table border="0" cellpadding="0" cellspacing="0" width="600" style="background: #fff;">
                                    <tbody>
                                    <tr>
                                        <td valign="top" style="background-color: #fff; padding:0 0 20px 0;">
                                            <table border="0" cellpadding="20" cellspacing="0" width="100%" style="font-family: Roboto,RobotoDraft,Helvetica,Arial,sans-serif;">
                                                <tbody>
                                                <tr>
                                                    <td valign="top" style="padding-bottom: 0px;">

                                                        <div  style="color:#000;font-family: Roboto,RobotoDraft,Helvetica,Arial,sans-serif;font-size:14px;line-height:150%;text-align:left;margin-top: 30px">
                                                            <h4 style="font-weight: 600; font-size: 18px; color: #000;">Dear {{$name}},</h4>
                                                            <p style="margin:0 0 16px; font-size: 14px; line-height: 26px; color: #000; text-align: left;">
                                                                Your account has been verified. You can now login to store panel.
                                                            </p>
                                                            <a href="{{ route('vendor.dashboard') }}">Click here</a> to go to the store panel.
                                                        </div>
                                                    </td>
                                                </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                        <tr style="background: #fff; padding: 20px 0;">
                            <td>
                                <div style="text-align: center; font-size: 14px; color: #555; padding: 20px; border-top: 1px solid #ddd;">
                                    © {{date("Y")}} {{env("APP_NAME")}}. All Rights Reserved.
                                </div>
                            </td>
                        </tr>
                        
                       
                        </tbody>
                    </table>
                </td>
            </tr>
       
        </tbody>
    </table>

</div>
</div>

</body>

</html>