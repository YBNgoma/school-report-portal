<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Report — {{ $student->name }}</title>
    <style>
        @page { margin: 28px 36px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #16213a; }
        table { width: 100%; border-collapse: collapse; }
        .brand-bar { background: #14286b; color: #ffffff; border-radius: 10px; }
        .brand-bar td { vertical-align: middle; padding: 12px 16px; }
        .school { font-size: 17px; font-weight: bold; letter-spacing: .6px; }
        .motto { font-size: 9px; color: #d7def2; font-style: italic; margin-top: 3px; }
        .term-pill { background: #d62b2b; color: #ffffff; font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; padding: 7px 14px; border-radius: 20px; text-align: center; }
        .title { text-align: center; font-size: 13px; font-weight: bold; margin: 14px 0 4px; text-transform: uppercase; letter-spacing: .6px; }
        .subtitle { text-align: center; font-size: 9px; color: #5a7085; margin-bottom: 10px; }
        .info td { vertical-align: top; padding: 8px 10px; }
        .info { background: #eef1f7; border-radius: 8px; }
        .label { font-size: 8px; color: #5a7085; text-transform: uppercase; letter-spacing: .6px; }
        .value { font-size: 12px; font-weight: bold; margin-top: 2px; }
        .stat td { text-align: center; padding: 10px 6px; vertical-align: top; }
        .stat { margin-top: 10px; }
        .stat-box { background: #ffffff; border: 1px solid #dde3ee; border-radius: 8px; padding: 8px 4px; }
        .stat-num { font-size: 20px; font-weight: bold; color: #14286b; }
        .stat-cap { font-size: 8px; color: #5a7085; text-transform: uppercase; letter-spacing: .5px; margin-top: 3px; }
        .section { font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: .6px; color: #14286b; margin: 16px 0 6px; border-bottom: 2px solid #d62b2b; padding-bottom: 4px; }
        .marks th { text-align: left; font-size: 8px; color: #ffffff; text-transform: uppercase; letter-spacing: .5px; padding: 7px 8px; background: #14286b; }
        .marks td { padding: 7px 8px; border-bottom: 1px solid #e7ebf3; vertical-align: middle; }
        .subject { font-size: 11px; font-weight: bold; }
        .teacher { font-size: 8px; color: #5a7085; text-transform: uppercase; }
        .score { font-weight: bold; font-size: 13px; color: #14286b; }
        .bar-outer { width: 110px; background: #e5e9f2; border-radius: 6px; height: 9px; }
        .bar-inner { height: 9px; border-radius: 6px; }
        .band { display: inline-block; font-size: 8px; font-weight: bold; text-transform: uppercase; padding: 2px 8px; border-radius: 10px; }
        .remarks td { vertical-align: top; padding: 0 10px 0 0; }
        .remark-box { border: 1px solid #c9a227; border-radius: 8px; padding: 10px 12px; }
        .remark-title { font-size: 9px; font-weight: bold; text-transform: uppercase; color: #14286b; letter-spacing: .5px; }
        .remark-body { font-size: 10px; margin-top: 6px; line-height: 1.55; }
        .sign { font-size: 10px; font-style: italic; margin-top: 8px; color: #14286b; }
        .footer { text-align: center; font-size: 8.5px; color: #5a7085; margin-top: 18px; border-top: 1px solid #dde3ee; padding-top: 8px; }
    </style>
</head>
<body>
    @include("reports.card")
</body>
</html>
