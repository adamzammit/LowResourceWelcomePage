# LowResourceWelcomePage
LimeSurvey Plugin that creates a new URL for the survey welcome page.

It can be enabled globally or on a survey by survey basis.

## Why??
On visiting the welcome page, LimeSurvey loads the entire survey construct into a session. It is not uncommon to see sessions of sizes over 1Mb. This means that if you send a large mailout and the mail servers all hit the welcome page, you will have a new 1Mb session for each email invitation. This can quickly overwhelm a server. 

This plugin still displays the welcome text and allows the respondent to proceed as usual, but only loads a smaller session (about 24Kb) until the user proceeds by clicking next.

## Installation

Download the zip from the [releases](https://github.com/adamzammit/LowResourceWelcomePage/releases) page and extract to your plugins folder. You can also clone directly from git: go to your plugins directory and type 
```
git clone https://github.com/adamzammit/LowResourceWelcomePage.git LowResourceWelcomePage
```

### Usage

Enable the plugin and choose if you want it globally or not. An additional URL will appear in the Share survey panel including the low resource start link. You can also view the link by visiting the plugin settings under the "Simple Plugin Settings" menu of your survey.

In all token emails (invitation, reminder, confirmation) the string: LOWRESOURCESURVEYURL is replaced with the low resource survey URL.

## Security

If you discover any security related issues, please email adam@acspri.org.au instead of using the issue tracker.

## Contributing

PR's are welcome!

## Usage

You are free to use/change/fork this code for your own products (licence is GPLv3), and I would be happy to hear how and what you are using it for!
