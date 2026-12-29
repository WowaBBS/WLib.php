<?
  $this->Load_Class('/UnitTest/Case');
  $this->Load_Class('/UnitTest/Report/Memory');
  $this->Load_UnitTest('/UnitTest/Attr/Sample');
  $this->Load_UnitTest('/UnitTest/Attr/SkipClass');
  $this->Load_UnitTest('/UnitTest/Attr/ProviderError');

  Use \WLib\UnitTest\Assert;

  Class Test_UnitTest_Attr Extends C_UnitTest_Case
  {
    Function Check($Name, $Cond)
    {
      $Assert=\WLib\UnitTest\C_Assert::Get();
      $Old   =$Assert->GetContext();
      $Res   =Assert::True($Cond, $Name);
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
      $Sample->Test_Register_Argument_Name_Value('B', 2);
      $Sample->Test_Register_Argument_Name_Value('Value', 3);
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

      $Partial=$this->FindEnd($Events, 'TestPartialArgs[part]');
      $this->Check('DataProvider partial args'      , $Partial && $Partial['Passed']===True);
      $Unknown=$this->FindEnd($Events, 'TestUnknownDependency');
      $this->Check('Unknown dependency skipped'     , $Unknown && $Unknown['Skipped']===True && $Unknown['Message']==='Unknown dependency: TestMissingDependency');
      $CycleA=$this->FindEnd($Events, 'TestCycleA');
      $CycleB=$this->FindEnd($Events, 'TestCycleB');
      $this->Check('Depends cycle A skipped'        , $CycleA && $CycleA['Skipped']===True && $CycleA['Message']==='Dependency failed: TestCycleB');
      $this->Check('Depends cycle B skipped'        , $CycleB && $CycleB['Skipped']===True && $CycleB['Message']==='Dependency not finished: TestCycleA');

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

    Function TestClassSkip()
    {
      $Loader=$this->Object_GetLoader();
      $Sample=$Loader->Create_UnitTest('/UnitTest/Attr/SkipClass');
      $Reporter=New \WLib\UnitTest\Report\C_Memory();
      $Sample->Test_GetContext()->SetReport($Reporter);
      $this->Quiet(Fn()=>$Sample->Test_Run());
      $Skipped=$this->FindEnd($Reporter->Events, 'TestRun');
      $this->Check('Class Skip attribute'           , $Skipped && $Skipped['Skipped']===True && $Skipped['Message']==='class skip');
      $Sample->Dispose();
    }

    Function TestProviderErrors()
    {
      $Loader=$this->Object_GetLoader();
      $Sample=$Loader->Create_UnitTest('/UnitTest/Attr/ProviderError');
      $Reporter=New \WLib\UnitTest\Report\C_Memory();
      $Sample->Test_GetContext()->SetReport($Reporter);
      $this->Quiet(Fn()=>$Sample->Test_Run());
      $Events=$Reporter->Events;
      $Missing=$this->FindEnd($Events, 'TestMissingProvider');
      $Empty=$this->FindEnd($Events, 'TestEmptyProvider');
      $Messages=[];
      ForEach($Events As $Event)
        If($Event['Type']==='Exception')
          $Messages[]=$Event['Message'];
      $this->Check('DataProvider error fails method' , $Missing && $Missing['Passed']===False);
      $this->Check('DataProvider empty fails method' , $Empty && $Empty['Passed']===False);
      $this->Check('DataProvider missing reported'   , In_Array('Data provider not found: MissingProvider', $Messages));
      $this->Check('DataProvider empty reported'     , In_Array('Data provider returned no data: EmptyProvider', $Messages));
      $Sample->Dispose();
    }
  }
