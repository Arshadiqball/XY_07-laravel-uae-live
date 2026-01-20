<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml"
    xmlns:o="urn:schemas-microsoft-com:office:office">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{env("APP_NAME")}}</title>
</head>

<body style="margin: 0; color: #ffffff;">

    <div marginwidth="0" marginheight="0">
    <div marginwidth="0" marginheight="0" id="" dir="ltr" style="background-color: #f4b81e; background-image: linear-gradient(to right top, #f4b81e, #f5c638, #f7d34d, #f9e062, #fbec77, #fbeb76, #faea74, #fae973, #f7db5c, #f5cc46, #f4bd2d, #f2ad0b); margin:0;padding:20px 0 20px 0;width:100%; margin: 0;">

    <table border="0" cellpadding="0" cellspacing="0" height="100%" width="100% ">
        <tbody>
            <tr>
                <td align="center" valign="top">
                    <table border="0" cellpadding="0" cellspacing="0" width="600" style="background:#000000;border-radius:3px!important">
                        <tbody>
                            <tr>
                                <td style="background: #000000;">
                                    <div style="padding: 15px 20px; background:#000000; padding-bottom: 15px;">
                                        <table style="background:#000000; font-family: Roboto,RobotoDraft,Helvetica,Arial,sans-serif;font-size:14px;width: 100%;">
                                            <tbody>
                                                <tr>
                                                    <td>
                                                        <img src="{{ asset('') }}admin-assets/assets/img/tapgo.png" alt="" style="max-width: 190px; margin-bottom: 0px; ">
                                                        <h2 style="color: #ffffff; font-size: 30px;line-height: 100%;">Welcome to The Livemarket.</h2>
                                                    </td>

                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                        <tr>
                            <td align="center" valign="top" style="background: #000000;">
                                <table border="0" cellpadding="0" cellspacing="0" width="600" style="background: #000000;">
                                    <tbody>
                                    <tr>
                                        <td valign="top" style="background-color: #111111;    background-image: linear-gradient(to bottom, #111111, #161616, #1b1b1b, #1f1f1f, #242424, #242424, #242424, #242424, #1f1f1f, #1b1b1b, #161616, #111111); padding:0;">
                                            <table border="0" cellpadding="20" cellspacing="0" width="100%" style="font-family: Roboto,RobotoDraft,Helvetica,Arial,sans-serif;">
                                                <tbody>
                                                <tr>
                                                    <td valign="top" style="padding-bottom: 0px;">

                                                        <div  style="color:#636363;font-family: Roboto,RobotoDraft,Helvetica,Arial,sans-serif;font-size:14px;line-height:150%;text-align:left;margin-top: 30px">
                                                            <h4 style="font-weight: 600; font-size: 18px; color: #ffffff;">Dear {{$name}},</h4>
                                                            <p style="margin:0 0 16px; font-size: 14px; line-height: 26px; color: #ffffff; text-align: left;">
                                                                We're so happy you are here
                                                            </p>

                                                            <p style="margin:0 0 16px; font-size: 14px; line-height: 26px; color: #ffffff; text-align: left;">
                                                                Congratulations! Your account has been successfully created. Please wait for a moment while our admin verifies your account. Once the verification is complete, you will be able to access and use the Livemarket platform . Thank you for your patience during this process.
                                                            </p>
                                                            <p style="margin:0 0 16px; font-size: 14px; line-height: 26px; color: #ffffff; text-align: left;">
                                                                @if(isset($user_type_id) && $user_type_id != 6) Copy this link for vendor panel {{route('vendor.login')}} @endif
                                                            </p>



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
                        <tr>
                            <td style="background: #000000;">
                                <div style="padding: 20px; background: #000000;">
                                    <table style="background: #000000; font-family: Roboto,RobotoDraft,Helvetica,Arial,sans-serif;font-size:14px;width: 100%;">
                                        <tbody>

                                            <tr>
                                                <td style="width: 100%;" colspan="2">
                                                    <table style="font-size: 14px; width: 100%;">
                                                        <tbody>


                                                            <tr>
                                                                <td colspan="2" valign="middle"
                                                                    style="padding:0;border:0;color:#aac482;font-family:Arial;font-size:12px;line-height:125%;text-align:center; background: #000000;">
                                                                    <p style="color: #ffffff; padding-top: 20px; font-style: 14px; margin-top: 0px">
                                                                        © {{date("Y")}} Livemarket. All Rights Reserved.</p>
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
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
