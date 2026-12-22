<?
  $this->Load_Class('/UnitTest/Case');
  $this->Load_Class('/UnitTest/Report/Memory');
  $this->Load_UnitTest('/UnitTest/Attr/Sample');

  Class Test_UnitTest_Attr Extends C_UnitTest_Case
  {
    Function Check($Name, $Cond)
    {
      $Assert=\WLib\UnitTest\C_Assert::Get();
      $Old   =$Assert->GetContext();
      $Res   =$this->AssertTrue($Cond, $Name);
      $Assert->SetContext($Old);
      Return $Res;
    }

    Function Quiet(Callable $Fn)
    {
      $Logger=$this->Object_GetLoader()->GetLogger();
      $Was   =$Logger->IsDisabled();
      $Logger->Disable();
      Try
      {
        Return $Fn();
      }
      Finally
      {
        $Logger->Enable(!$Was);
      }
    }

    Function FindEnd(Array $Events, String $Name):Array
    {
      ForEach($Events As $Event)
        If($Event['Event']==='End' && $Event['Type']==='Method' && $Event['Name']===$Name)
          Return $Event;
      Return [];
    }

    Function TestAttributes()
    {
      $Loader=$this->Object_GetLoader();
      $Sample=$Loader->Create_UnitTest('/UnitTest/Attr/Sample');
      $Ctx=$Sample->Test_GetContext();
      $Reporter=New \WLib\UnitTest\Report\C_Memory();
      $Ctx->SetReport($Reporter);
      $this->Quiet(Fn()=>$Sample->Test_Run());
      $Events=$Reporter->Events;

      $AddOne=$this->FindEnd($Events, 'TestAdd[one]');
      $AddTwo=$this->FindEnd($Events, 'TestAdd[two]');
      $this->Check('DataProvider one passed'        , $AddOne && $AddOne['Passed']===True);
      $this->Check('DataProvider two passed'        , $AddTwo && $AddTwo['Passed']===True);

      $Skipped=$this->FindEnd($Events, 'TestSkipped');
      $this->Check('Skip method skipped'            , $Skipped && $Skipped['Skipped']===True && $Skipped['Message']==='not ready');

      $Expected=$this->FindEnd($Events, 'TestExpected');
      $this->Check('ExpectedException passed'       , $Expected && $Expected['Passed']===True);
      $Mismatch=$this->FindEnd($Events, 'TestExpectedMismatch');
      $this->Check('ExpectedException mismatch'     , $Mismatch && $Mismatch['Passed']===False);
      $Regex=$this->FindEnd($Events, 'TestRegexExpected');
      $this->Check('ExpectedException regex'        , $Regex && $Regex['Passed']===True);

      $Grouped=$this->FindEnd($Events, 'TestGrouped');
      $this->Check('Group class and method'         , $Grouped && In_Array('all', $Grouped['Groups']) && In_Array('math', $Grouped['Groups']));
      $this->Check('Tag class and method'           , $Grouped && In_Array('fixture', $Grouped['Tags']) && In_Array('fast', $Grouped['Tags']));

      $After=$this->FindEnd($Events, 'TestAfter');
      $this->Check('Depends passed'                 , $After && $After['Passed']===True && !$After['Skipped']);
      $AfterSkipped=$this->FindEnd($Events, 'TestAfterSkipped');
      $this->Check('Depends on skipped skipped'     , $AfterSkipped && $AfterSkipped['Skipped']===True && Str_Contains($AfterSkipped['Message'], 'TestSkipped'));

      $ExceptionPassed=[];
      ForEach($Events As $Event)
        If($Event['Event']==='End' && $Event['Type']==='Exception')
          $ExceptionPassed[]=$Event['Passed'];
      $this->Check('Exception event results'        , $ExceptionPassed===[True, False, True]);

      $Case=[];
      ForEach($Events As $Event)
        If($Event['Event']==='End' && $Event['Type']==='Case')
          $Case=$Event;
      $this->Check('Case failed by mismatch'        , $Case && $Case['Passed']===False);

      $Sample->Dispose();
    }
  }
