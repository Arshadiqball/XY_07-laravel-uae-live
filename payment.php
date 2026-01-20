<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Embedded Payment</title>
    <style>
    </style>
    <link rel="icon" href="Asset 1@4x.png"></link>
</head>

<body style="background-color: white;">
    <script src="https://demo.myfatoorah.com/payment/v1/session.js"></script>

    <div style="width:400px; margin: auto;">
        <div id="unified-session"></div>
    </div>

    


    <script>
        var sessionId = "5b57e873-2366-4456-b20c-0388cf152ff8";
        var countryCode = "KWT";
        var currencyCode = "KWD";
        var amount = "0.25";

        var config = {
            sessionId: sessionId,
            countryCode: countryCode,
            currencyCode: currencyCode,
            amount: amount,
            callback: payment,
            containerId: "unified-session",
            paymentOptions: ["GooglePay", "ApplePay", "Card"], //"GooglePay", "ApplePay", "Card", "STCPay"
            supportedNetworks: ["visa", "masterCard", "mada", "amex"], //"visa", "masterCard", "mada", "amex"
            language: "en", //ar en
            settings: {
              /* applePay: {
                    supportedNetworks: "["visa", "masterCard", "mada"]",
                    containerId: "",
                    callback: paymentAP,
                    language: "ar",

                    style: {
                        frameHeight: "50px",
                        frameWidth: "100%",

                        button: {
                            height: "40px",
                            type: "pay", //["plain", "buy", "pay", "checkout", "continue", "book", "donate", "subscribe", "reload", "add", "topup", "order", "rent", "support", "contribute", "setup", "tip"]
                            borderRadius: "10px"
                        }
                    },

                    useCustomButton: false,
                    sessionStarted: sessionStarted,
                    sessionCanceled: sessionCanceled,
                    requiredShippingContactFields: ["postalAddress", "name", "phone", "email"],
                    requiredBillingContactFields: ["postalAddress", "name", "phone"]
                },
                /*googlePay: {
                    //supportedNetworks: ["visa", "masterCard"],
                    //containerId: "google-pay",
                    //callback: paymentGP,
					//language: "ar",

                    style: {
                        frameHeight: "70px",
                        frameWidth: "100%",

                        button: {
                            height: "40px",
                            type: "pay", //Accepted texts ["book", "buy", "checkout", "donate", "order", "pay", "plain", "subscribe"]
                            borderRadius: "10px",
                            color: "black",
                            language: "en"
                        }
                    }
                },*/
                /*card: {
                    onCardBinChanged: handleCardBinChanged,

                    style: {
                        hideNetworkIcons: false,
                        cardHeight: "180px",
                        tokenHeight: "180px",

                        input: {
                            color: "black",
                            fontSize: "20px",
                            fontFamily: "Times",
                            inputHeight: "32px",
                            inputMargin: "-1px",
                            borderColor: "black",
                            //backgroundColor: "green",
                            borderWidth: "1px",
                            borderRadius: "30px",
                            outerRadius: "10px",
                            //boxShadow: "0 0 10px 5px purple, 0 0 15px 10px lightblue"

                            placeHolder: {
                                holderName: "Name On Card",
                                cardNumber: "Number",
                                expiryDate: "MM/YY",
                                securityCode: "CVV"
                            }
                        },

                        text: {
                            saveCard: "Save card info for future payments",
                            addCard: "Use another Card!",
                            deleteAlert: {
                                title: "Delete",
                                message: "Are you sure?",
                                confirm: "YES",
                                cancel: "NO"
                            }
                        },

                        label: {
                            display: false,
                            color: "black",
                            fontSize: "13px",
                            fontWeight: "bold",
                            fontFamily: "Times",

                            text: {
                                holderName: "Card Holder Name",
                                cardNumber: "Card Number",
                                expiryDate: "Expiry Date",
                                securityCode: "Security Code"
                            }
                        },

                        error: {
                            borderColor: "red",
                            //boxShadow: "0 0 10px 5px purple, 0 0 15px 10px lightblue",
                            borderRadius: "8px"
                        },

                        button: {
                            useCustomButton: false,
                            //onButtonClicked: submit,//You will have to implement this function and call myfatoorah.submitCardPayment()
                            textContent: "Pay",
                            fontSize: "16px",
                            fontFamily: "Times",
                            color: "white",
                            backgroundColor: "#4daee0",
                            height: "30px",
                            borderRadius: "8px",
                            width: "70%",
                            margin: "0 auto",
                            cursor: "pointer"
                        },

                        separator: {
                            useCustomSeparator: false,
                            textContent: "Enter your card",
                            fontSize: "20px",
                            color: "#4daee0",
                            fontFamily: "sans-serif",
                            textSpacing: "2px",
                            lineStyle: "dashed",
                            lineColor: "black",
                            lineThickness: "3px"
                        }
                    }
                },*/
                stcPay: {
                    //containerId: "stc-pay",
                    //callback: paymentSTC,

                    mobileNumber: "0557877988",
                    useCustomButton: false,
                    sessionStarted: stcSessionStarted,
                    style: {
                        frameHeight: "40px",
                        frameWidth: "100%",

                        //language: "en",
                        //input: {

                        //color: "#582490",
                        //fontSize: "14px",
                        //fontFamily: "'roboto', sans-serif",
                        //inputHeight: "40px",

                        //borderColor: "black",
                        //borderWidth: "2px",
                        //borderRadius: "9px",

                        //placeHolder: {
                        //  mobileNumber: "05________",
                        //otpValue: "Enter OTP!"
                        //}
                        //},
                        //button: {
                        //borderRadius: "9px",
                        //height: "40px"
                        //}
                    }
                }
            }
        };


        myfatoorah.init(config);
        //myfatoorah.submitStcOtp("1234");

        //Embedded Functions
        function payment(response) {
            //Pass session id to your backend here
            if (response.isSuccess) {
                switch (response.paymentType) {
                    case "ApplePay":
                        console.log("Apple Pay Response>>\n" + JSON.stringify(response));
                        break;
                    case "GooglePay":
                        console.log("Google Pay response >>\n" + JSON.stringify(response));
                        break;
                    case "Card":
                        console.log("Card Response >>\n" + JSON.stringify(response));
                        break;
                    case "StcPay":
                        console.log("STC Pay response >>\n" + JSON.stringify(response));
                        break;
                    default:
                        console.log("Unknown payment type >>\n" + JSON.stringify(response));
                        break;
                }
            } else {
                console.log("error", response);
            }
        }

        // #region STC Pay
        function stcSessionStarted(data) {
            console.log("STC Session Started\n" + JSON.stringify(data));
        }

        function paymentSTC(response) {
            //Here you need to pass session id to you backend here
            var sessionId = response.sessionId;
            var STCMobileNumber = response.mobileNumber;

            console.log("SessionID via STC >> ", sessionId);
            console.log("Mobile Number via STC >> ", STCMobileNumber);
            console.log("response via STC >> ", response);
        }

        // #endregion

        function sessionCanceled() {
            console.log("Failed");
        }

        function sessionStarted() {
            console.log("Start");
        }

        //This function enables you to update the amount displayed on Apple Pay and Google Pay after the initiation of the config.
        function updateAmount(amount) {
            myfatoorah.updateAmount(amount);
        }

        //You need to implement here the handling of the callback for Apple Pay
        function paymentAP(response) {
            //Here you need to pass session id to you backend here
            var sessionId = response.sessionId;
            var cardBrandAP = response.card.brand;

            console.log("SessionID via AP >> ", sessionId);
            console.log("cardBrand via AP >> ", cardBrandAP);
            console.log("response via AP >> ", response);
        }

        //You need to implement here the handling of the callback for Google Pay
        function paymentGP(response) {
            //Here you need to pass session id to you backend here
            var sessionId = response.sessionId;
            var cardBrandGP = response.card.brand;

            console.log("SessionID via GP >> ", sessionId);
            console.log("cardBrand via GP >> ", cardBrandGP);
            console.log("response via GP >> ", response);
        }

        //Here you implement the function of clicking on the payment button using your own function
        function submit() {
            console.log("Submit");
            myfatoorah.submitCardPayment(); //It is mandatory to call this function
        }

        //Here you implement the function of clicking on your custom payment button
        function customSubmit() {
            console.log("Custom Submit");
            myfatoorah.submitCardPayment(); //It is mandatory to call this function
        }

        function handleCardBinChanged(response) {
            console.log(response);
        }

        //Here you specify the actions you need to do when customer clicks on your custom Apple Pay button
        function startApplePay() {
            console.log("using custom button");
            myfatoorah.initApplePayPayment(); //It is mandatory to call this function
        }
    </script>
</body>

</html> 