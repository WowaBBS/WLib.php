<?
NameSpace WLib\UnitTest\Log;

Use \WLib\System\T_ThreadVars As ThreadVars;
Use \WLib\UnitTest\C_Assert As Assert;
Use \WLib\Log\Logger;

Class T_Expect
{
  Const LoggerKey='WLib\Log\Logger';

  Var $Assert   =Null;
  Var $Vars     =Null;
  Var $State    =[];
  Var $OldLogger=Null;
  Var $Recorder =Null;
  Var $MinLevel =0;
  Var $Expected =[];
  Var $Message  ='';
  Var $Finished =False;
  Var $Failed   =False;
  Var $Loader   =Null;

  Function __Construct(Assert $Assert, String $MinLevel='Warning', Array $Expected=[], String $Message='')
  {
    $this->Assert =$Assert;
    $this->Message=$Message;
    $this->Loader =\WLib\Object\C_Loader::Get();

    $Levels=\T_Log_Level::GetMapByName();
    $Level =$Levels[$MinLevel]?? Null;
    If(!$Level)
      Throw New \InvalidArgumentException('Unknown log level: '.$MinLevel);
    $this->MinLevel=$Level->Index;

    $this->Vars     =ThreadVars::Current();
    $this->OldLogger=Logger::Get();
    $this->State    =$this->Vars->SaveValue(Static::LoggerKey);

    $Recorder=$this->Loader->Create_Object('/UnitTest/Log/Recorder', [
      'Old'     =>$this->OldLogger,
      'MinLevel'=>$this->MinLevel,
      'LogLevel'=>'Debug',
    ]);
    $this->Recorder=$Recorder;
    $this->Vars->SetValue(Static::LoggerKey, $Recorder);

    ForEach($Expected As $Item)
      $this->Add($Item);
  }

  Function Add(...$Args):Self
  {
    If($this->Finished)
      Throw New \LogicException('Log expectation is already finished');
    $Item=Count($Args)===1? $Args[0]:$Args;
    $this->Expected[]=$Item;
    Return $this;
  }

  Function Done():Bool
  {
    If($this->Finished)
      Return $this->Failed;
    $this->Finished=True;

    $Same=ThreadVars::Current()===$this->Vars;
    $this->Vars->RestoreValue(Static::LoggerKey, $this->State, $this->OldLogger);

    $Items=$this->Recorder? $this->Recorder->Items:[];
    If($this->Recorder)
    {
      $this->Recorder->Dispose();
      $this->Recorder=Null;
    }

    If(!$Same)
    {
      $this->Failed=True;
      $this->Assert->Ok(False,
        $this->Message!==''? $this->Message:'ThreadVars changed during log expectation'
      );
      Return True;
    }

    $Actual=[];
    ForEach($Items As $Item)
      $Actual[]=$Item['Line'];

    $Matchers=[];
    $Display =[];
    $Error   ='';
    ForEach($this->Expected As $Entry)
    {
      [$Matcher,$Text,$Error]=$this->_Compile($Entry);
      If($Error!=='')
        Break;
      $Matchers[]=$Matcher;
      $Display[] =$Text;
    }

    $Ok=$Error==='';
    If($Ok && Count($Matchers)!==Count($Items))
      $Ok=False;
    If($Ok)
      ForEach($Matchers As $Index=>$Matcher)
        If(!$this->_Matches($Matcher, $Items[$Index]))
        {
          $Ok=False;
          Break;
        }

    If($Ok)
    {
      $this->Assert->Ok(True, $this->Message);
      Return False;
    }

    If($Error!=='')
    {
      $this->Failed=True;
      $this->Assert->Ok(False, $Error);
      Return True;
    }

    $this->Failed=True;
    $this->Assert->Same($Display, $Actual,
      $this->Message!==''? $this->Message:'Log expectation failed'
    );
    Return True;
  }

  Function __Destruct()
  {
    $this->Done();
  }

  Protected Function _Compile($Entry):Array
  {
    If(Is_String($Entry))
      Return [
        ['Type'=>'Exact', 'Line'=>$Entry],
        $Entry,
        '',
      ];

    If(Is_Array($Entry))
    {
      If(($Entry[0]?? '')==='RegExp')
      {
        $Pattern=(String)($Entry[1]??'');
        If(@Preg_Match($Pattern, '')===False)
          Return [[], $Pattern, 'Invalid regexp: '.$Pattern];
        Return [
          ['Type'=>'RegExp', 'Pattern'=>$Pattern],
          $Pattern,
          '',
        ];
      }

      $LevelName=(String)($Entry[0]??'');
      $Levels=\T_Log_Level::GetMapByName();
      $Level=$Levels[$LevelName]?? Null;
      If(!$Level)
        Return [[], '', 'Unknown log level: '.$LevelName];

      $Parts=Array_Slice($Entry, 1);
      [$Line,$RegExps]=$this->_RenderExpected($Level, $Parts);
      If(!$RegExps)
        Return [
          ['Type'=>'Item', 'Level'=>$LevelName, 'Line'=>$Line],
          $Line,
          '',
        ];

      $Compiled=$this->_CompileLine($Line, $RegExps);
      If($Compiled['Error']!=='')
        Return [[], $Line, $Compiled['Error']];
      Return [
        ['Type'=>'Item', 'Level'=>$LevelName, 'Pattern'=>$Compiled['Pattern']],
        $Compiled['Display'],
        '',
      ];
    }

    If($Entry InstanceOf T_RegExp)
    {
      $Pattern=$Entry->Pattern;
      If(@Preg_Match($Pattern, '')===False)
        Return [[], $Pattern, 'Invalid regexp: '.$Pattern];
      Return [
        ['Type'=>'RegExp', 'Pattern'=>$Pattern],
        $Pattern,
        '',
      ];
    }

    Return [[], '', 'Unsupported log expectation'];
  }

  Protected Function _RenderExpected($Level, Array $Parts):Array
  {
    $Stream=$this->Loader->Create_Object('/Stream/String');
    $Format=$this->Loader->Create_Object('/UnitTest/Log/Format', [
      'Stream'=>$Stream,
      'Buffer'=>False,
    ]);
    If($Level->Show!==False)
      $Format->WriteLogLevel($Level->Show, $Level);
    $Format->Write(...$Parts);
    $Line  =$Stream->Buffer;
    $RegExps=$Format->RegExps;
    $Format->Dispose();
    $Stream->Dispose();
    Return [$Line, $RegExps];
  }

  Protected Function _CompileLine(String $Line, Array $RegExps):Array
  {
    $Tokens=Array_Keys($RegExps);
    $Quoted=Array_Map(Static Fn($Token)=>Preg_Quote($Token, '~'), $Tokens);
    $Parts =Preg_Split('~('.Implode('|', $Quoted).')~', $Line, -1, PREG_SPLIT_DELIM_CAPTURE);

    $Bodies=[];
    ForEach($RegExps As $RegExp)
      $Bodies[]=$RegExp->GetInlinePattern();

    $Delimiter=Null;
    ForEach(['~','#','%','!','@',';',':','|','^','&','*','+',',','.','?','/',"'",'"','='] As $Candidate)
    {
      $Found=False;
      ForEach($Bodies As $Body)
        If(StrPos($Body, $Candidate)!==False)
        {
          $Found=True;
          Break;
        }
      If(!$Found)
      {
        $Delimiter=$Candidate;
        Break;
      }
    }
    If($Delimiter===Null)
      Return ['Pattern'=>'', 'Display'=>$Line, 'Error'=>'Can not select regexp delimiter'];

    $Res=$Delimiter.'^';
    ForEach($Parts As $Part)
    {
      If(Array_Key_Exists($Part, $RegExps))
      {
        $Res.='(?:'.$RegExps[$Part]->GetInlinePattern().')';
      }
      Else
        $Res.=Preg_Quote($Part, $Delimiter);
    }
    $Res.='$'.$Delimiter;

    If(@Preg_Match($Res, '')===False)
      Return ['Pattern'=>'', 'Display'=>$Line, 'Error'=>'Invalid expected regexp'];

    $Display=$Line;
    ForEach($RegExps As $Token=>$RegExp)
      $Display=Str_Replace($Token, $RegExp->Pattern, $Display);

    Return ['Pattern'=>$Res, 'Display'=>$Display, 'Error'=>''];
  }

  Protected Function _Matches(Array $Matcher, Array $Item):Bool
  {
    $Line=$Item['Line'];
    Switch($Matcher['Type'])
    {
    Case 'Exact':
      Return $Line===$Matcher['Line'];
    Case 'RegExp':
      Return @Preg_Match($Matcher['Pattern'], $Line)===1;
    Case 'Item':
      If(($Matcher['Level']??'')!==$Item['Level'])
        Return False;
      If(Array_Key_Exists('Pattern', $Matcher))
        Return @Preg_Match($Matcher['Pattern'], $Line)===1;
      Return $Line===$Matcher['Line'];
    }
    Return False;
  }
}
?>
